<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\Gout;
use App\Models\Membre;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

final class GoutController
{
    private const AVIS = [
        "aime" => "Aimé",
        "pas_aime" => "Pas aimé",
        "allergie" => "Allergie",
    ];

    public function index(): void
    {
        $this->verifierRole();
        $foyerId = $this->foyerId();
        $membreId = $this->membreId($foyerId);
        $isParent = $this->estParent();
        $filtres = ["membre_id" => "", "avis" => ""];
        $erreursFiltres = [];

        if ($isParent) {
            $avis = $_GET["avis"] ?? "";
            if (!is_string($avis)) {
                $erreursFiltres[] = "Le filtre d'avis est invalide.";
            } else {
                $avis = trim($avis);
                if ($avis !== ""
                    && ValidationService::validate(["avis" => $avis], ["avis" => "in:aime,pas_aime,allergie"]) !== []
                ) {
                    $erreursFiltres[] = "Le filtre d'avis est invalide.";
                } else {
                    $filtres["avis"] = $avis;
                }
            }

            $membreFiltre = $_GET["membre_id"] ?? "";
            if (!is_string($membreFiltre)) {
                $erreursFiltres[] = "Le filtre de membre est invalide.";
            } else {
                $membreFiltre = trim($membreFiltre);
                if ($membreFiltre !== ""
                    && ValidationService::validate(
                        ["membre_id" => $membreFiltre],
                        ["membre_id" => "integer"],
                    ) !== []
                ) {
                    $erreursFiltres[] = "Le filtre de membre est invalide.";
                } elseif ($membreFiltre !== ""
                    && !Membre::query()
                        ->where("foyer_id", $foyerId)
                        ->whereKey((int) $membreFiltre)
                        ->exists()
                ) {
                    $erreursFiltres[] = "Le filtre de membre est invalide.";
                } else {
                    $filtres["membre_id"] = $membreFiltre;
                }
            }
        }

        $query = Gout::query()
            ->with("membre.user")
            ->whereHas("membre", static function (Builder $query) use ($foyerId): void {
                $query->where("foyer_id", $foyerId);
            });

        if ($isParent) {
            if ($filtres["membre_id"] !== "") {
                $query->where("membre_id", (int) $filtres["membre_id"]);
            }
            if ($filtres["avis"] !== "") {
                $query->where("avis", $filtres["avis"]);
            }
        } else {
            $query->where("membre_id", $membreId);
        }

        $page = max(1, (int) ($_GET["page"] ?? 1));
        $pageSize = 10;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $lastPage);
        $gouts = $query->orderBy("aliment")->orderBy("id")->offset(($page-1)*$pageSize)->limit($pageSize)->get();
        $fp = array_filter($filtres, static fn(string $v): bool => $v !== "");

        view("gouts/index", [
            "title" => "Goûts alimentaires",
            "gouts" => $gouts,
            "isParent" => $isParent,
            "membreId" => $membreId,
            "membres" => $isParent
                ? Membre::query()->with("user")->where("foyer_id", $foyerId)->orderBy("id")->get()
                : [],
            "filtres" => $filtres,
            "erreursFiltres" => $erreursFiltres,
            "avis" => self::AVIS,
            "pagination" => $this->pagination($page, $lastPage, "/gouts", $fp),
        ]);
    }

    public function create(): void
    {
        $this->verifierRole();

        view("gouts/form", [
            "title" => "Ajouter un goût",
            "gout" => null,
            "action" => "/gouts",
            "avis" => self::AVIS,
        ]);
    }

    public function store(): void
    {
        $this->verifierRole();
        $membreId = $this->membreId($this->foyerId());
        $data = $this->input();
        $erreurs = $this->valider($data, $membreId);
        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/gouts/create");
        }

        try {
            Gout::query()->create([
                "membre_id" => $membreId,
                "aliment" => $data["aliment"],
                "avis" => $data["avis"],
            ]);
        } catch (QueryException $exception) {
            if (!$this->estDoublonAliment($exception)) {
                throw $exception;
            }

            FlashService::withInput($data, ["aliment" => "Cet aliment figure déjà dans vos goûts."]);
            redirect_to("/gouts/create");
        }

        FlashService::add("success", "Le goût a été ajouté.");
        redirect_to("/gouts");
    }

    public function edit(string $id): void
    {
        $gout = $this->goutDuMembre($id);
        view("gouts/form", [
            "title" => "Modifier un goût",
            "gout" => $gout,
            "action" => "/gouts/{$gout->id}",
            "avis" => self::AVIS,
        ]);
    }

    public function update(string $id): void
    {
        $gout = $this->goutDuMembre($id);
        $data = $this->input();
        $erreurs = $this->valider($data, (int) $gout->membre_id, (int) $gout->id);
        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/gouts/{$gout->id}/edit");
        }

        try {
            $gout->update([
                "aliment" => $data["aliment"],
                "avis" => $data["avis"],
            ]);
        } catch (QueryException $exception) {
            if (!$this->estDoublonAliment($exception)) {
                throw $exception;
            }

            FlashService::withInput($data, ["aliment" => "Cet aliment figure déjà dans vos goûts."]);
            redirect_to("/gouts/{$gout->id}/edit");
        }

        FlashService::add("success", "Le goût a été mis à jour.");
        redirect_to("/gouts");
    }

    public function destroy(string $id): void
    {
        $gout = $this->goutDuMembre($id);
        $gout->delete();

        FlashService::add("success", "Le goût a été supprimé.");
        redirect_to("/gouts");
    }

    private function goutDuMembre(string $id): Gout
    {
        $this->verifierRole();
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Gout::query()
            ->where("membre_id", $this->membreId($this->foyerId()))
            ->findOrFail((int) $id);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $data = [];
        foreach (["aliment", "avis"] as $champ) {
            $valeur = $_POST[$champ] ?? "";
            $data[$champ] = is_string($valeur) ? trim($valeur) : "";
        }

        return $data;
    }

    /** @param array<string, string> $data
     *  @return array<string, string>
     */
    private function valider(array $data, int $membreId, ?int $goutId = null): array
    {
        return ValidationService::validate($data + [
            "membre_id" => $membreId,
            "gout_id" => $goutId,
        ], [
            "aliment" => "required|max:100|unique_scope:gouts,aliment,membre_id,gout_id",
            "avis" => "required|in:aime,pas_aime,allergie",
        ]);
    }

    private function estDoublonAliment(QueryException $exception): bool
    {
        return str_contains(
            $exception->getMessage(),
            "UNIQUE constraint failed: gouts.membre_id, gouts.aliment",
        );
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
        if (!is_string($role) || !in_array($role, ["parent_principal", "coparent", "ado", "enfant"], true)) {
            throw new ForbiddenException();
        }
    }

    private function estParent(): bool
    {
        $role = AuthService::user()["role"] ?? null;
        return in_array($role, ["parent_principal", "coparent"], true);
    }

    private function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    private function membreId(int $foyerId): int
    {
        $membreId = AuthService::user()["membre_id"] ?? null;
        if (!is_numeric($membreId)
            || (int) $membreId < 1
            || !Membre::query()
                ->where("foyer_id", $foyerId)
                ->whereKey((int) $membreId)
                ->exists()
        ) {
            throw new ModelNotFoundException();
        }

        return (int) $membreId;
    }
}
