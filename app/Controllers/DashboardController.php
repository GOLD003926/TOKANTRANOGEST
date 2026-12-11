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
use App\Services\AlerteService;
use App\Services\AuthService;
use App\Services\ValidationService;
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
        [
            "periode" => $periode,
            "debut" => $debut,
            "fin" => $fin,
            "du" => $du,
            "au" => $au,
            "libelle" => $libellePeriode,
            "erreur" => $erreurPeriode,
        ] = $this->periodeParent();

        $transactionsPeriode = Transaction::query()
            ->where("foyer_id", $foyerId)
            ->whereBetween("date_transaction", [$debut, $fin]);
        $graphique = $this->donneesGraphique($foyerId, $debut, $fin);

        view("dashboard/parent", [
            "title" => "Tableau de bord",
            "foyer" => $foyer,
            "periode" => $periode,
            "du" => $du,
            "au" => $au,
            "libellePeriode" => $libellePeriode,
            "erreurPeriode" => $erreurPeriode,
            "soldeTotalEnveloppes" => (float) Capsule::table("v_solde_enveloppes")
                ->where("foyer_id", $foyerId)
                ->sum("solde"),
            "entreesPeriode" => (float) (clone $transactionsPeriode)
                ->where("type", "entree")
                ->sum("montant"),
            "sortiesPeriode" => (float) (clone $transactionsPeriode)
                ->where("type", "sortie")
                ->sum("montant"),
            "demandesEnAttente" => DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->where("statut", "en_attente")
                ->count(),
            "alertesSoldesBas" => AlerteService::soldesBas($foyerId),
            "alertesDemandesRetard" => AlerteService::demandesEnRetard($foyerId),
            "seuilSoldeBas" => (int) round(AlerteService::SEUIL_SOLDE_BAS * 100),
            "joursRetard" => AlerteService::JOURS_RETARD,
            "graphique" => $graphique["lignes"],
            "graphiqueMax" => $graphique["max"],
            "graphiqueUnite" => $graphique["unite"],
            "dernieresTransactions" => Transaction::query()
                ->with(["enveloppe", "membre.user"])
                ->where("foyer_id", $foyerId)
                ->orderByDesc("date_transaction")
                ->orderByDesc("id")
                ->limit(self::NB_RECENTES)
                ->get(),
        ]);
    }

    /** @return array{periode: string, debut: string, fin: string, du: string, au: string, libelle: string, erreur: ?string} */
    private function periodeParent(): array
    {
        $aujourdhui = new DateTimeImmutable("today");
        $periode = $_GET["periode"] ?? "mois";
        $erreur = null;

        if (!is_string($periode) || !in_array($periode, ["mois", "mois_precedent", "30j", "personnalise"], true)) {
            $erreur = "La période demandée est invalide.";
            $periode = "mois";
        }

        if ($periode === "mois") {
            $debutDt = $aujourdhui->modify("first day of this month");
            $finDt = $aujourdhui->modify("last day of this month");
        } elseif ($periode === "mois_precedent") {
            $debutDt = $aujourdhui->modify("first day of last month");
            $finDt = $aujourdhui->modify("last day of last month");
        } elseif ($periode === "30j") {
            $debutDt = $aujourdhui->modify("-29 days");
            $finDt = $aujourdhui;
        } else {
            $du = $_GET["du"] ?? "";
            $au = $_GET["au"] ?? "";
            $datesValides = is_string($du) && is_string($au)
                && $du !== "" && $au !== ""
                && ValidationService::validate(["du" => $du], ["du" => "date"]) === []
                && ValidationService::validate(["au" => $au], ["au" => "date"]) === [];

            if (!$datesValides) {
                $erreur = "Choisissez une date de début et une date de fin valides.";
                $periode = "mois";
                $debutDt = $aujourdhui->modify("first day of this month");
                $finDt = $aujourdhui->modify("last day of this month");
            } else {
                $debutDt = new DateTimeImmutable($du);
                $finDt = new DateTimeImmutable($au);
                if ($debutDt > $finDt) {
                    $erreur = "La date de début doit précéder la date de fin.";
                    $periode = "mois";
                    $debutDt = $aujourdhui->modify("first day of this month");
                    $finDt = $aujourdhui->modify("last day of this month");
                }
            }
        }

        return [
            "periode" => $periode,
            "debut" => $debutDt->format("Y-m-d"),
            "fin" => $finDt->format("Y-m-d"),
            "du" => $debutDt->format("Y-m-d"),
            "au" => $finDt->format("Y-m-d"),
            "libelle" => "Du " . $debutDt->format("d/m/Y") . " au " . $finDt->format("d/m/Y"),
            "erreur" => $erreur,
        ];
    }

    /** @return array{lignes: array<int, array{label: string, entrees: float, sorties: float}>, max: float, unite: string} */
    private function donneesGraphique(int $foyerId, string $debut, string $fin): array
    {
        $debutDt = new DateTimeImmutable($debut);
        $finDt = new DateTimeImmutable($fin);
        $nbJours = (int) $debutDt->diff($finDt)->days + 1;
        $parMois = $nbJours > 62;

        $query = Transaction::query()
            ->where("foyer_id", $foyerId)
            ->whereBetween("date_transaction", [$debut, $fin]);

        if ($parMois) {
            $lignes = $query
                ->selectRaw("substr(date_transaction, 1, 7) AS periode, type, SUM(montant) AS total")
                ->groupBy("periode", "type")
                ->get();
        } else {
            $lignes = $query
                ->selectRaw("date_transaction AS periode, type, SUM(montant) AS total")
                ->groupBy("periode", "type")
                ->get();
        }

        $valeurs = [];
        foreach ($lignes as $ligne) {
            $valeurs[(string) $ligne->periode][(string) $ligne->type] = (float) $ligne->total;
        }

        $resultat = [];
        if ($parMois) {
            $curseur = $debutDt->modify("first day of this month");
            $finCurseur = $finDt->modify("first day of this month");
            while ($curseur <= $finCurseur) {
                $cle = $curseur->format("Y-m");
                $resultat[] = [
                    "label" => $curseur->format("m/Y"),
                    "entrees" => $valeurs[$cle]["entree"] ?? 0.0,
                    "sorties" => $valeurs[$cle]["sortie"] ?? 0.0,
                ];
                $curseur = $curseur->modify("+1 month");
            }
        } else {
            $curseur = $debutDt;
            while ($curseur <= $finDt) {
                $cle = $curseur->format("Y-m-d");
                $resultat[] = [
                    "label" => $curseur->format("d/m"),
                    "entrees" => $valeurs[$cle]["entree"] ?? 0.0,
                    "sorties" => $valeurs[$cle]["sortie"] ?? 0.0,
                ];
                $curseur = $curseur->modify("+1 day");
            }
        }

        $max = 0.0;
        foreach ($resultat as $ligne) {
            $max = max($max, $ligne["entrees"], $ligne["sorties"]);
        }

        return ["lignes" => $resultat, "max" => $max, "unite" => $parMois ? "mois" : "jour"];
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
