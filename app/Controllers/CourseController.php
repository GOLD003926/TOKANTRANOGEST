<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\ListeCourse;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class CourseController
{
    public function index(): void
    {
        $this->verifierRole();
        $foyerId = $this->foyerId();
        [$semaineDebut, $erreurSemaine] = $this->semaineDepuis($_GET);
        $query = ListeCourse::query()
            ->where("foyer_id", $foyerId)
            ->where("semaine_debut", $semaineDebut);
        $allCourses = (clone $query)->get();
        $totalEstime = $allCourses->sum(
            static fn(ListeCourse $course): float => (float) $course->quantite * (float) $course->prix_estime,
        );

        $page = max(1, (int) ($_GET["page"] ?? 1));
        $pageSize = 10;
        $total = $allCourses->count();
        $lastPage = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $lastPage);
        $courses = $query->orderBy("achete")->orderBy("article")->orderBy("id")
            ->offset(($page - 1) * $pageSize)->limit($pageSize)->get();
        $lundi = new DateTimeImmutable($semaineDebut);
        $fp = ["semaine_debut" => $semaineDebut];

        view("courses/index", [
            "title" => "Liste de courses",
            "courses" => $courses,
            "semaineDebut" => $semaineDebut,
            "semaineFin" => $lundi->modify("+6 days")->format("Y-m-d"),
            "semainePrecedente" => $lundi->modify("-7 days")->format("Y-m-d"),
            "semaineSuivante" => $lundi->modify("+7 days")->format("Y-m-d"),
            "totalEstime" => $totalEstime,
            "erreurSemaine" => $erreurSemaine,
            "pagination" => $this->pagination($page, $lastPage, "/courses", $fp),
        ]);
    }

    public function create(): void
    {
        $this->verifierRole();
        [$semaineDebut, $erreurSemaine] = $this->semaineDepuis($_GET);

        view("courses/form", [
            "title" => "Ajouter un article",
            "course" => null,
            "action" => "/courses",
            "semaineDebut" => $semaineDebut,
            "erreurSemaine" => $erreurSemaine,
        ]);
    }

    public function store(): void
    {
        $this->verifierRole();
        $foyerId = $this->foyerId();
        $data = $this->input();
        $erreurs = $this->valider($data);
        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/courses/create");
        }

        $course = ListeCourse::query()->create([
            "foyer_id" => $foyerId,
            "semaine_debut" => $data["semaine_debut"],
            "article" => $data["article"],
            "quantite" => (float) $data["quantite"],
            "prix_estime" => (float) $data["prix_estime"],
            "achete" => false,
            "ajoute_par" => $this->auteurId(),
        ]);

        FlashService::add("success", "L'article a été ajouté à la liste de courses.");
        redirect_to($this->urlSemaine((string) $course->semaine_debut));
    }

    public function edit(string $id): void
    {
        $this->verifierRole();
        $course = $this->courseDuFoyer($id);

        view("courses/form", [
            "title" => "Modifier un article",
            "course" => $course,
            "action" => "/courses/{$course->id}",
            "semaineDebut" => (string) $course->semaine_debut,
            "erreurSemaine" => null,
        ]);
    }

    public function update(string $id): void
    {
        $this->verifierRole();
        $course = $this->courseDuFoyer($id);
        $data = $this->input();
        $erreurs = $this->valider($data);
        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/courses/{$course->id}/edit");
        }

        $course->update([
            "semaine_debut" => $data["semaine_debut"],
            "article" => $data["article"],
            "quantite" => (float) $data["quantite"],
            "prix_estime" => (float) $data["prix_estime"],
        ]);

        FlashService::add("success", "L'article a été mis à jour.");
        redirect_to($this->urlSemaine($data["semaine_debut"]));
    }

    public function toggleAchete(string $id): void
    {
        $this->verifierRole();
        $course = $this->courseDuFoyer($id);
        $achete = $_POST["achete"] ?? "";
        $achete = is_string($achete) ? trim($achete) : "";
        $erreurs = ValidationService::validate(
            ["achete" => $achete],
            ["achete" => "required|in:0,1"],
        );
        if ($erreurs !== []) {
            FlashService::add("error", "L'état de l'article est invalide.");
            redirect_to($this->urlSemaine((string) $course->semaine_debut));
        }

        $course->update(["achete" => $achete === "1"]);
        FlashService::add(
            "success",
            $achete === "1" ? "L'article est marqué comme acheté." : "L'article est marqué comme à acheter.",
        );
        redirect_to($this->urlSemaine((string) $course->semaine_debut));
    }

    public function destroy(string $id): void
    {
        $this->verifierRole();
        $course = $this->courseDuFoyer($id);
        $semaineDebut = (string) $course->semaine_debut;
        $course->delete();

        FlashService::add("success", "L'article a été supprimé de la liste de courses.");
        redirect_to($this->urlSemaine($semaineDebut));
    }

    private function courseDuFoyer(string $id): ListeCourse
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return ListeCourse::query()
            ->where("foyer_id", $this->foyerId())
            ->findOrFail((int) $id);
    }

    /** @param array<string, mixed> $query
     *  @return array{0: string, 1: ?string}
     */
    private function semaineDepuis(array $query): array
    {
        $semaine = $query["semaine_debut"] ?? null;
        if ($semaine === null) {
            return [$this->semaineCourante(), null];
        }
        if (!is_string($semaine)
            || ValidationService::validate(
                ["semaine_debut" => trim($semaine)],
                ["semaine_debut" => "required|date|monday"],
            ) !== []
        ) {
            return [$this->semaineCourante(), "La semaine sélectionnée est invalide. Choisissez un lundi."];
        }

        return [trim($semaine), null];
    }

    private function semaineCourante(): string
    {
        return (new DateTimeImmutable("today"))->modify("monday this week")->format("Y-m-d");
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $data = [];
        foreach (["article", "quantite", "prix_estime", "semaine_debut"] as $champ) {
            $valeur = $_POST[$champ] ?? "";
            $data[$champ] = is_string($valeur) ? trim($valeur) : "";
        }

        return $data;
    }

    /** @param array<string, string> $data
     *  @return array<string, string>
     */
    private function valider(array $data): array
    {
        return ValidationService::validate($data, [
            "article" => "required|max:100",
            "quantite" => "required|numeric|positive",
            "prix_estime" => "required|numeric|min_value:0",
            "semaine_debut" => "required|date|monday",
        ]);
    }

    /** @param array<string,string> $filtres */
    private function pagination(int $page, int $lastPage, string $route, array $filtres): array
    {
        $debut=max(1,$page-2); $fin=min($lastPage,$page+2); $pages=range($debut,$fin); $urls=[];
        foreach($pages as $n){$q=$filtres;$q['page']=(string)$n;$urls[$n]=$route.'?'.http_build_query($q);}
        $base=function(int $p) use($route,$filtres){$q=$filtres;$q['page']=(string)$p;return $route.'?'.http_build_query($q);};
        return ['currentPage'=>$page,'lastPage'=>$lastPage,'pages'=>$pages,'previousUrl'=>$page>1?$base($page-1):null,'nextUrl'=>$page<$lastPage?$base($page+1):null,'pageUrls'=>$urls];
    }

    private function verifierRole(): void
    {
        $role = AuthService::user()["role"] ?? null;
        if (!is_string($role) || !in_array($role, ["parent_principal", "coparent"], true)) {
            throw new ForbiddenException();
        }
    }

    private function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    private function auteurId(): int
    {
        $userId = AuthService::id();
        if ($userId === null || $userId < 1) {
            throw new ModelNotFoundException();
        }

        return $userId;
    }

    private function urlSemaine(string $semaineDebut): string
    {
        return "/courses?" . http_build_query(["semaine_debut" => $semaineDebut]);
    }
}