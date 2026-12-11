<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\DemandeArgent;
use App\Models\Membre;
use App\Services\AlerteService;
use App\Services\AuthService;
use App\Services\DemandeArgentService;
use App\Services\FlashService;
use App\Services\NotificationService;
use App\Services\SoumissionService;
use App\Services\ValidationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class DemandeArgentController
{
    private const STATUTS = [
        "en_attente" => "En attente",
        "accepte" => "Acceptée",
        "refuse" => "Refusée",
    ];

    public function index(): void
    {
        $this->verifierRoleLecture();
        $foyerId = $this->foyerId();
        $isParent = $this->estParent();
        $filtres = [
            "statut" => "",
            "membre_id" => "",
            "retard" => "",
            "tri" => "created_at",
            "sens" => "desc",
        ];
        $erreursFiltres = [];

        $statut = $_GET["statut"] ?? "";
        if (!is_string($statut)) {
            $erreursFiltres[] = "Le filtre de statut est invalide.";
        } else {
            $statut = trim($statut);
            if ($statut !== ""
                && ValidationService::validate(
                    ["statut" => $statut],
                    ["statut" => "in:en_attente,accepte,refuse"],
                ) !== []
            ) {
                $erreursFiltres[] = "Le filtre de statut est invalide.";
            } else {
                $filtres["statut"] = $statut;
            }
        }

        if ($isParent) {
            $membreId = $_GET["membre_id"] ?? "";
            if (!is_string($membreId)) {
                $erreursFiltres[] = "Le filtre de membre est invalide.";
            } else {
                $membreId = trim($membreId);
                if ($membreId !== ""
                    && ValidationService::validate(
                        ["membre_id" => $membreId],
                        ["membre_id" => "integer"],
                    ) !== []
                ) {
                    $erreursFiltres[] = "Le filtre de membre est invalide.";
                } elseif ($membreId !== ""
                    && !Membre::query()
                        ->where("foyer_id", $foyerId)
                        ->whereKey((int) $membreId)
                        ->exists()
                ) {
                    $erreursFiltres[] = "Le filtre de membre est invalide.";
                } else {
                    $filtres["membre_id"] = $membreId;
                }
            }
        }

        $retard = $_GET["retard"] ?? "";
        if (!is_string($retard)
            || ($retard !== "" && ValidationService::validate(["retard" => $retard], ["retard" => "in:1"]) !== [])
        ) {
            $erreursFiltres[] = "Le filtre de retard est invalide.";
        } else {
            $filtres["retard"] = $retard;
        }

        $triBrut = $_GET["tri"] ?? "created_at";
        $sensBrut = $_GET["sens"] ?? "desc";
        if (!is_string($triBrut) || !in_array($triBrut, ["created_at", "montant", "statut", "motif"], true)) {
            $erreursFiltres[] = "Le tri demandé est invalide.";
        } else {
            $filtres["tri"] = $triBrut;
        }
        if (!is_string($sensBrut) || !in_array($sensBrut, ["asc", "desc"], true)) {
            $erreursFiltres[] = "Le sens du tri est invalide.";
        } else {
            $filtres["sens"] = $sensBrut;
        }

        $query = DemandeArgent::query()
            ->with("membre.user")
            ->where("foyer_id", $foyerId)
            ->whereHas("membre", static function (Builder $query) use ($foyerId): void {
                $query->where("foyer_id", $foyerId);
            });

        if (!$isParent) {
            $query->where("membre_id", $this->membreId($foyerId));
        } else {
            if ($filtres["membre_id"] !== "") {
                $query->where("membre_id", (int) $filtres["membre_id"]);
            }
        }
        if ($filtres["statut"] !== "") {
            $query->where("statut", $filtres["statut"]);
        }
        if ($filtres["retard"] === "1") {
            $query->where("statut", "en_attente")
                ->where("created_at", "<=", AlerteService::seuilRetard());
        }

        $page = max(1, (int) ($_GET["page"] ?? 1));
        $pageSize = 10;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $lastPage);
        $tri = in_array($filtres["tri"], ["created_at", "montant", "statut", "motif"], true)
            ? $filtres["tri"]
            : "created_at";
        $sens = $filtres["sens"] === "asc" ? "asc" : "desc";
        $demandes = $query->orderBy($tri, $sens)->orderBy("id", $sens)
            ->offset(($page - 1) * $pageSize)->limit($pageSize)->get();

        $filtresPagination = array_filter($filtres, static fn(string $v): bool => $v !== "");
        view("demandes/index", [
            "title" => "Demandes d'argent",
            "demandes" => $demandes,
            "isParent" => $isParent,
            "filtres" => $filtres,
            "erreursFiltres" => $erreursFiltres,
            "statuts" => self::STATUTS,
            "membres" => $isParent
                ? Membre::query()->with("user")->where("foyer_id", $foyerId)->orderBy("id")->get()
                : [],
            "pagination" => $this->pagination($page, $lastPage, "/demandes", $filtresPagination),
        ]);
    }

    public function show(string $id): void
    {
        $this->verifierRoleLecture();
        $demande = $this->demandeDuFoyer($id);

        if (!$this->estParent()) {
            $membreId = $this->membreId($this->foyerId());
            if ((int) $demande->membre_id !== $membreId) {
                throw new ForbiddenException();
            }
        }

        view("demandes/show", [
            "title" => "Détail de la demande",
            "demande" => $demande,
            "isParent" => $this->estParent(),
            "statuts" => self::STATUTS,
        ]);
    }

    public function create(): void
    {
        $this->verifierRoleEnfant();

        view("demandes/form", [
            "title" => "Demander de l'argent",
        ]);
    }

    public function store(): void
    {
        $this->verifierRoleEnfant();

        if (SoumissionService::dejaTraitee()) {
            FlashService::add("info", t("offline.duplicate"));
            redirect_to(SoumissionService::retour());
        }

        [$data, $erreursFormat] = $this->input(["montant", "motif"]);
        $erreurs = array_merge(
            ValidationService::validate($data, [
                "montant" => "required|numeric|positive",
                "motif" => "required|max:255",
            ]),
            $erreursFormat,
        );

        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/demandes/create");
        }

        $foyerId = $this->foyerId();
        $membreId = $this->membreId($foyerId);
        $auteurId = AuthService::id();
        if ($auteurId === null) {
            throw new ModelNotFoundException();
        }

        $demande = DemandeArgentService::creer(
            $foyerId,
            $membreId,
            (float) $data["montant"],
            $data["motif"],
            $auteurId,
        );
        SoumissionService::consommer();
        NotificationService::demandeCreee($demande);

        FlashService::add("success", "Votre demande a été envoyée à vos parents.");
        redirect_to("/demandes");
    }

    public function accepter(string $id): void
    {
        $this->traiter($id, "accepte");
    }

    public function refuser(string $id): void
    {
        $this->traiter($id, "refuse");
    }

    private function traiter(string $id, string $statut): void
    {
        $this->verifierRoleParent();
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        [$data, $erreursFormat] = $this->input(["commentaire"]);
        $erreurs = array_merge(
            ValidationService::validate($data, ["commentaire" => "max:255"]),
            $erreursFormat,
        );
        if ($erreurs !== []) {
            FlashService::withInput($data, $erreurs);
            redirect_to("/demandes");
        }

        $auteurId = AuthService::id();
        if ($auteurId === null) {
            throw new ModelNotFoundException();
        }

        $traitee = DemandeArgentService::traiter(
            (int) $id,
            $this->foyerId(),
            $auteurId,
            $statut,
            $data["commentaire"] === "" ? null : $data["commentaire"],
        );

        if (!$traitee) {
            FlashService::add("error", "Cette demande a déjà été traitée.");
            redirect_to("/demandes");
        }

        $demande = $this->demandeDuFoyer($id);
        NotificationService::decision($demande, $statut);

        FlashService::add(
            "success",
            $statut === "accepte" ? "La demande a été acceptée." : "La demande a été refusée.",
        );
        redirect_to("/demandes");
    }

    /** @param array<int, string> $champs
     *  @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function input(array $champs): array
    {
        $data = [];
        $erreurs = [];
        foreach ($champs as $champ) {
            $valeur = $_POST[$champ] ?? "";
            if (!is_string($valeur)) {
                $data[$champ] = "";
                $erreurs[$champ] = "Le format de cette valeur est invalide.";
                continue;
            }

            $data[$champ] = trim($valeur);
        }

        return [$data, $erreurs];
    }

    /** @param array<string,string> $filtres */
    private function pagination(int $page, int $lastPage, string $route, array $filtres): array
    {
        $debut = max(1, $page - 2);
        $fin = min($lastPage, $page + 2);
        $pages = range($debut, $fin);
        $urls = [];
        foreach ($pages as $n) { $query = $filtres; $query["page"] = (string)$n; $urls[$n] = $route . "?" . http_build_query($query); }
        $base = function (int $p) use ($route, $filtres): string { $query=$filtres; $query["page"]=(string)$p; return $route."?".http_build_query($query); };
        return ["currentPage"=>$page,"lastPage"=>$lastPage,"pages"=>$pages,"previousUrl"=>$page>1?$base($page-1):null,"nextUrl"=>$page<$lastPage?$base($page+1):null,"pageUrls"=>$urls];
    }

    private function verifierRoleLecture(): void
    {
        if (!in_array($this->roleCode(), ["parent_principal", "coparent", "ado", "enfant"], true)) {
            throw new ForbiddenException();
        }
    }

    private function verifierRoleEnfant(): void
    {
        if (!in_array($this->roleCode(), ["ado", "enfant"], true)) {
            throw new ForbiddenException();
        }
    }

    private function verifierRoleParent(): void
    {
        if (!$this->estParent()) {
            throw new ForbiddenException();
        }
    }

    private function demandeDuFoyer(string $id): DemandeArgent
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        $demande = DemandeArgent::query()
            ->with(["membre.user", "traiteur", "transaction", "historique.utilisateur"])
            ->where("foyer_id", $this->foyerId())
            ->whereHas("membre", function (Builder $query): void {
                $query->where("foyer_id", $this->foyerId());
            })
            ->findOrFail((int) $id);

        return $demande;
    }

    private function estParent(): bool
    {
        return in_array($this->roleCode(), ["parent_principal", "coparent"], true);
    }

    private function roleCode(): string
    {
        $role = AuthService::user()["role"] ?? null;
        return is_string($role) ? $role : "";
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