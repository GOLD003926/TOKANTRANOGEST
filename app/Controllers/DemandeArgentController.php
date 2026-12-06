<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\DemandeArgent;
use App\Models\Membre;
use App\Services\AuthService;
use App\Services\DemandeArgentService;
use App\Services\FlashService;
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
        $filtres = ["statut" => "", "membre_id" => ""];
        $erreursFiltres = [];

        if ($isParent) {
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

        $query = DemandeArgent::query()
            ->with("membre.user")
            ->where("foyer_id", $foyerId)
            ->whereHas("membre", static function (Builder $query) use ($foyerId): void {
                $query->where("foyer_id", $foyerId);
            });

        if (!$isParent) {
            $query->where("membre_id", $this->membreId($foyerId));
        } else {
            if ($filtres["statut"] !== "") {
                $query->where("statut", $filtres["statut"]);
            }
            if ($filtres["membre_id"] !== "") {
                $query->where("membre_id", (int) $filtres["membre_id"]);
            }
        }

        view("demandes/index", [
            "title" => "Demandes d'argent",
            "demandes" => $query->orderByDesc("created_at")->orderByDesc("id")->get(),
            "isParent" => $isParent,
            "filtres" => $filtres,
            "erreursFiltres" => $erreursFiltres,
            "statuts" => self::STATUTS,
            "membres" => $isParent
                ? Membre::query()->with("user")->where("foyer_id", $foyerId)->orderBy("id")->get()
                : [],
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
        DemandeArgent::query()->create([
            "foyer_id" => $foyerId,
            "membre_id" => $this->membreId($foyerId),
            "montant" => (float) $data["montant"],
            "motif" => $data["motif"],
        ]);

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