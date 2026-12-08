<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Categorie;
use App\Models\Enveloppe;
use App\Models\Transaction;
use App\Services\AuthService;
use App\Services\CsvService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;

final class ImportExportController
{
    private const HEADERS = ["date", "type", "montant", "description", "enveloppe", "categorie"];
    private const MAX_SIZE = 2 * 1024 * 1024;
    private const INSERT_BATCH_SIZE = 90;

    public function index(): void
    {
        view("transactions/import", ["title" => "Import et export CSV"]);
    }

    public function exemple(): void
    {
        $rows = [
            self::HEADERS,
            [
                date("Y-m-d"),
                "sortie",
                "25.50",
                "Exemple de dépense",
                "Nom exact de l'enveloppe",
                "Nom exact de la catégorie",
            ],
        ];

        $this->download("exemple-transactions.csv", $rows);
    }

    public function export(): void
    {
        $foyerId = $this->foyerId();
        $filtres = $this->filtresExport($foyerId);
        $query = $this->requeteExport($foyerId, $filtres)
            ->leftJoin("enveloppes", "transactions.enveloppe_id", "=", "enveloppes.id")
            ->leftJoin("categories", "transactions.categorie_id", "=", "categories.id")
            ->select([
                "transactions.*",
                "enveloppes.nom as enveloppe_nom",
                "categories.nom as categorie_nom",
            ]);

        $query = $this->appliquerTriExport($query, $filtres["tri"], $filtres["sens"]);

        $rows = (function () use ($query): \Generator {
            yield self::HEADERS;

            foreach ($query->cursor() as $transaction) {
                $values = [
                    (string) $transaction->date_transaction,
                    (string) $transaction->type,
                    (string) $transaction->montant,
                    (string) ($transaction->description ?? ""),
                    (string) ($transaction->enveloppe_nom ?? ""),
                    (string) ($transaction->categorie_nom ?? ""),
                ];

                yield array_map([CsvService::class, "protectFormula"], $values);
            }
        })();

        $this->download("transactions-" . date("Y-m-d") . ".csv", $rows);
    }

    public function importer(): void
    {
        $fichier = $_FILES["fichier"] ?? null;
        if (!is_array($fichier) || !isset($fichier["error"]) || !is_int($fichier["error"])) {
            $this->erreurImport("Sélectionnez un fichier CSV.");
        }

        if ($fichier["error"] !== UPLOAD_ERR_OK) {
            $message = match ($fichier["error"]) {
                UPLOAD_ERR_NO_FILE => "Sélectionnez un fichier CSV.",
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Le fichier dépasse la limite de 2 Mo.",
                UPLOAD_ERR_PARTIAL => "Le fichier n'a été que partiellement téléversé.",
                default => "Le téléversement du fichier a échoué.",
            };
            $this->erreurImport($message);
        }

        $nom = $fichier["name"] ?? null;
        $chemin = $fichier["tmp_name"] ?? null;
        $taille = $fichier["size"] ?? null;
        if (!is_string($nom)
            || strtolower(pathinfo($nom, PATHINFO_EXTENSION)) !== "csv"
            || !is_string($chemin)
            || $chemin === ""
            || !is_uploaded_file($chemin)
            || !is_int($taille)
        ) {
            $this->erreurImport("Le fichier doit être un fichier CSV téléversé valide.");
        }

        $tailleReelle = filesize($chemin);
        if ($taille > self::MAX_SIZE || $tailleReelle === false || $tailleReelle > self::MAX_SIZE) {
            $this->erreurImport("Le fichier ne doit pas dépasser 2 Mo.");
        }

        $foyerId = $this->foyerId();
        $auteurId = AuthService::id();
        if ($auteurId === null) {
            throw new ModelNotFoundException();
        }

        $enveloppes = Enveloppe::query()->where("foyer_id", $foyerId)->get(["id", "nom"]);
        $enveloppesParNom = [];
        foreach ($enveloppes as $enveloppe) {
            $enveloppesParNom[(string) $enveloppe->nom] = (int) $enveloppe->id;
        }

        $categories = Categorie::query()
            ->where(static function (Builder $query) use ($foyerId): void {
                $query->whereNull("foyer_id")->orWhere("foyer_id", $foyerId);
            })
            ->orderByRaw("CASE WHEN foyer_id = ? THEN 0 ELSE 1 END", [$foyerId])
            ->orderBy("id")
            ->get(["id", "foyer_id", "nom", "type"]);
        $categoriesParNomEtType = [];
        foreach ($categories as $categorie) {
            $cle = $this->cleCategorie((string) $categorie->type, (string) $categorie->nom);
            $categoriesParNomEtType[$cle] ??= (int) $categorie->id;
        }

        $erreurs = [];
        $nombreLignes = 0;
        $enteteValide = false;

        try {
            foreach (CsvService::read($chemin) as $record) {
                if ($record["type"] === "header") {
                    $entetes = array_map(
                        static fn(?string $value): string => mb_strtolower(trim((string) $value)),
                        $record["values"],
                    );
                    if ($entetes !== self::HEADERS) {
                        $erreurs[] = "En-têtes CSV invalides. Colonnes attendues : " . implode(";", self::HEADERS) . ".";
                        break;
                    }
                    $enteteValide = true;
                    continue;
                }

                $nombreLignes++;
                $valeurs = array_map(
                    static fn(?string $value): string => trim((string) $value),
                    $record["values"],
                );
                $motifs = [];

                if (count($valeurs) !== count(self::HEADERS)) {
                    $motifs[] = "la ligne doit contenir exactement six colonnes";
                } else {
                    $data = [
                        "date" => $valeurs[0],
                        "type" => $valeurs[1],
                        "montant" => $valeurs[2],
                        "description" => $valeurs[3],
                    ];
                    $validation = ValidationService::validate($data, [
                        "date" => "required|date",
                        "type" => "required|in:entree,sortie",
                        "montant" => "required|numeric|positive",
                        "description" => "max:255",
                    ]);
                    foreach ($validation as $champ => $message) {
                        $motifs[] = ucfirst($champ) . " : " . $message;
                    }

                    if (!isset($enveloppesParNom[$valeurs[4]])) {
                        $motifs[] = "Enveloppe inconnue dans ce foyer.";
                    }
                    if (!isset($categoriesParNomEtType[$this->cleCategorie($valeurs[1], $valeurs[5])])) {
                        $motifs[] = "Catégorie inconnue dans ce foyer ou incompatible avec le type.";
                    }
                }

                if ($motifs !== []) {
                    $erreurs[] = "Ligne {$record["line"]} : " . implode(" ", $motifs);
                }
            }
        } catch (RuntimeException) {
            $this->erreurImport("Le fichier CSV n'a pas pu être lu.");
        }

        if (!$enteteValide) {
            if ($erreurs === []) {
                $erreurs[] = "Le fichier CSV est vide ou ne contient pas d'en-têtes.";
            }
        } elseif ($nombreLignes === 0) {
            $erreurs[] = "Le fichier ne contient aucune transaction à importer.";
        }

        if ($erreurs !== []) {
            foreach ($erreurs as $erreur) {
                FlashService::add("error", $erreur);
            }
            redirect_to("/transactions/import");
        }

        $importees = Capsule::connection()->transaction(function () use (
            $chemin,
            $foyerId,
            $auteurId,
            $enveloppesParNom,
            $categoriesParNomEtType,
        ): int {
            $lot = [];
            $nombre = 0;

            foreach (CsvService::read($chemin) as $record) {
                if ($record["type"] === "header") {
                    continue;
                }

                $valeurs = array_map(
                    static fn(?string $value): string => trim((string) $value),
                    $record["values"],
                );
                $lot[] = [
                    "foyer_id" => $foyerId,
                    "type" => $valeurs[1],
                    "montant" => (float) $valeurs[2],
                    "frequence" => "ponctuelle",
                    "description" => $valeurs[3] === "" ? null : $valeurs[3],
                    "date_transaction" => $valeurs[0],
                    "enveloppe_id" => $enveloppesParNom[$valeurs[4]],
                    "categorie_id" => $categoriesParNomEtType[$this->cleCategorie($valeurs[1], $valeurs[5])],
                    "auteur_id" => $auteurId,
                ];
                $nombre++;

                if (count($lot) >= self::INSERT_BATCH_SIZE) {
                    Transaction::query()->insert($lot);
                    $lot = [];
                }
            }

            if ($lot !== []) {
                Transaction::query()->insert($lot);
            }

            return $nombre;
        });

        FlashService::add("success", "{$importees} transaction(s) importée(s).");
        redirect_to("/transactions");
    }

    private function filtresExport(int $foyerId): array
    {
        $filtres = [
            "du" => "",
            "au" => "",
            "type" => "",
            "enveloppe_id" => "",
            "categorie_id" => "",
            "membre_id" => "",
            "recherche" => "",
            "tri" => "date_transaction",
            "sens" => "desc",
        ];
        $regles = [
            "du" => "date",
            "au" => "date",
            "type" => "in:entree,sortie",
            "enveloppe_id" => "integer",
            "categorie_id" => "integer",
            "membre_id" => "integer",
            "recherche" => "max:100",
        ];
        $erreurs = [];

        foreach ($regles as $champ => $regle) {
            $valeur = $_GET[$champ] ?? "";
            if (!is_string($valeur)) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }

            $valeur = trim($valeur);
            if ($valeur !== "" && ValidationService::validate([$champ => $valeur], [$champ => $regle]) !== []) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }
            $filtres[$champ] = $valeur;
        }

        $triBrut = $_GET["tri"] ?? "date_transaction";
        $sensBrut = $_GET["sens"] ?? "desc";
        if (!is_string($triBrut) || !in_array($triBrut, ["date_transaction", "montant", "type", "description", "categorie", "enveloppe", "membre"], true)) {
            $erreurs[] = "Le tri demandé est invalide.";
        } else {
            $filtres["tri"] = $triBrut;
        }
        if (!is_string($sensBrut) || !in_array($sensBrut, ["asc", "desc"], true)) {
            $erreurs[] = "Le sens du tri est invalide.";
        } else {
            $filtres["sens"] = $sensBrut;
        }

        if ($filtres["du"] !== "" && $filtres["au"] !== "" && $filtres["du"] > $filtres["au"]) {
            $erreurs[] = "La période demandée est invalide.";
        }
        if ($filtres["enveloppe_id"] !== ""
            && !Enveloppe::query()
                ->where("foyer_id", $foyerId)
                ->whereKey((int) $filtres["enveloppe_id"])
                ->exists()
        ) {
            $erreurs[] = "Le filtre d'enveloppe est invalide.";
        }
        if ($filtres["categorie_id"] !== ""
            && !Categorie::query()
                ->whereKey((int) $filtres["categorie_id"])
                ->where(static function (Builder $query) use ($foyerId): void {
                    $query->whereNull("foyer_id")->orWhere("foyer_id", $foyerId);
                })
                ->exists()
        ) {
            $erreurs[] = "Le filtre de catégorie est invalide.";
        }
        if ($filtres["membre_id"] !== ""
            && !Capsule::table("membres")
                ->where("foyer_id", $foyerId)
                ->where("id", (int) $filtres["membre_id"])
                ->exists()
        ) {
            $erreurs[] = "Le filtre de membre est invalide.";
        }

        if ($erreurs !== []) {
            FlashService::add("error", implode(" ", $erreurs));
            redirect_to("/transactions");
        }

        return $filtres;
    }

    private function appliquerTriExport(Builder $query, string $tri, string $sens): Builder
    {
        $direction = $sens === "asc" ? "asc" : "desc";

        switch ($tri) {
            case "montant":
                $query->orderBy("transactions.montant", $direction);
                break;
            case "type":
                $query->orderBy("transactions.type", $direction);
                break;
            case "description":
                $query->orderBy("transactions.description", $direction);
                break;
            case "categorie":
                $query->orderBy("categories.nom", $direction);
                break;
            case "enveloppe":
                $query->orderBy("enveloppes.nom", $direction);
                break;
            case "membre":
                $query->leftJoin("membres", "transactions.membre_id", "=", "membres.id")
                    ->leftJoin("users", "membres.user_id", "=", "users.id")
                    ->orderBy("users.nom", $direction);
                break;
            default:
                $query->orderBy("transactions.date_transaction", $direction);
                break;
        }

        return $query->orderBy("transactions.id", $direction);
    }

    private function requeteExport(int $foyerId, array $filtres): Builder
    {
        $query = Transaction::query()->where("transactions.foyer_id", $foyerId);

        foreach (["du" => ">=", "au" => "<="] as $champ => $operateur) {
            if ($filtres[$champ] !== "") {
                $query->where("transactions.date_transaction", $operateur, $filtres[$champ]);
            }
        }
        foreach (["type", "enveloppe_id", "categorie_id", "membre_id"] as $champ) {
            if ($filtres[$champ] !== "") {
                $query->where("transactions." . $champ, $filtres[$champ]);
            }
        }
        if ($filtres["recherche"] !== "") {
            $query->where("transactions.description", "like", "%" . $filtres["recherche"] . "%");
        }

        return $query;
    }

    private function download(string $filename, iterable $rows): never
    {
        header("Content-Type: text/csv; charset=UTF-8");
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header("X-Content-Type-Options: nosniff");
        header("Cache-Control: private, no-store");

        $stream = fopen("php://output", "wb");
        if ($stream === false) {
            throw new RuntimeException("Le flux de téléchargement CSV ne peut pas être ouvert.");
        }

        CsvService::write($rows, $stream);
        fclose($stream);
        exit;
    }

    private function erreurImport(string $message): never
    {
        FlashService::add("error", $message);
        redirect_to("/transactions/import");
    }

    private function cleCategorie(string $type, string $nom): string
    {
        return $type . "\0" . $nom;
    }

    private function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }
}