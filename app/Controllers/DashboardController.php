<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\DemandeArgent;
use App\Models\Foyer;
use App\Models\Membre;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuthService;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class DashboardController
{
    private const NB_RECENTES = 5;

    private const STATUTS_DEMANDE = [
        "en_attente" => "En attente",
        "accepte" => "Acceptée",
        "refuse" => "Refusée",
    ];

    public function index(): void
    {
        $user = AuthService::user();
        $role = $user["role"] ?? null;

        if (!is_string($role)) {
            throw new ForbiddenException();
        }

        if ($role === "admin") {
            $this->tableauAdmin();
            return;
        }
        if (in_array($role, ["parent_principal", "coparent"], true)) {
            $this->tableauParent($user);
            return;
        }
        if (in_array($role, ["ado", "enfant"], true)) {
            $this->tableauMembre($user);
            return;
        }

        throw new ForbiddenException();
    }

    private function tableauParent(array $user): void
    {
        $foyerId = $this->foyerId($user);
        $foyer = Foyer::query()->findOrFail($foyerId);
        $premierJour = new DateTimeImmutable("first day of this month");
        $debutMois = $premierJour->format("Y-m-d");
        $finMois = $premierJour->modify("last day of this month")->format("Y-m-d");
        $transactionsMois = Transaction::query()
            ->where("foyer_id", $foyerId)
            ->whereBetween("date_transaction", [$debutMois, $finMois]);

        view("dashboard/parent", [
            "title" => "Tableau de bord",
            "foyer" => $foyer,
            "moisCourant" => $premierJour->format("m/Y"),
            "soldeTotalEnveloppes" => (float) Capsule::table("v_solde_enveloppes")
                ->where("foyer_id", $foyerId)
                ->sum("solde"),
            "entreesMois" => (float) (clone $transactionsMois)
                ->where("type", "entree")
                ->sum("montant"),
            "sortiesMois" => (float) (clone $transactionsMois)
                ->where("type", "sortie")
                ->sum("montant"),
            "demandesEnAttente" => DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->where("statut", "en_attente")
                ->count(),
            "dernieresTransactions" => Transaction::query()
                ->with(["enveloppe", "membre.user"])
                ->where("foyer_id", $foyerId)
                ->orderByDesc("date_transaction")
                ->orderByDesc("id")
                ->limit(self::NB_RECENTES)
                ->get(),
        ]);
    }

    private function tableauMembre(array $user): void
    {
        $foyerId = $this->foyerId($user);
        $membreId = $this->membreId($user, $foyerId);
        $foyer = Foyer::query()->findOrFail($foyerId);

        view("dashboard/enfant", [
            "title" => "Mon espace",
            "foyer" => $foyer,
            "soldeArgentPoche" => (float) (Capsule::table("v_solde_membres")
                ->where("foyer_id", $foyerId)
                ->where("membre_id", $membreId)
                ->value("solde") ?? 0),
            "dernieresTransactions" => Transaction::query()
                ->where("foyer_id", $foyerId)
                ->where("membre_id", $membreId)
                ->orderByDesc("date_transaction")
                ->orderByDesc("id")
                ->limit(self::NB_RECENTES)
                ->get(),
            "dernieresDemandes" => DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->where("membre_id", $membreId)
                ->orderByDesc("created_at")
                ->orderByDesc("id")
                ->limit(self::NB_RECENTES)
                ->get(),
            "statutsDemandes" => self::STATUTS_DEMANDE,
        ]);
    }

    private function tableauAdmin(): void
    {
        view("dashboard/admin", [
            "title" => "Administration",
            "nombreFoyers" => Foyer::query()->count(),
            "utilisateursActifs" => User::query()->where("actif", true)->count(),
            "utilisateursParRole" => Role::query()
                ->withCount("users")
                ->orderBy("libelle")
                ->get(),
        ]);
    }

    private function foyerId(array $user): int
    {
        $foyerId = $user["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    private function membreId(array $user, int $foyerId): int
    {
        $membreId = $user["membre_id"] ?? null;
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
