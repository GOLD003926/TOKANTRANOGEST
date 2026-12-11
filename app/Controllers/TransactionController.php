<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\Categorie;
use App\Models\Enveloppe;
use App\Models\Membre;
use App\Models\Transaction;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\SoumissionService;
use App\Services\ValidationService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class TransactionController
{
    private const PAGE_SIZE = 15;

    public function index(): void
    {
        $this->verifierRoleLecture();
        $foyerId = self::foyerId();
        $isAdo = self::roleCode() === "ado";
        [$filtres, $erreursFiltre, $vue, $page] = $this->filtres($foyerId, $isAdo);
        $query = $this->requeteFoyer($foyerId, $filtres, $isAdo);

        $donnees = [
            "title" => "Transactions",
            "isAdo" => $isAdo,
            "vue" => $vue,
            "filtres" => $filtres,
            "erreursFiltre" => $erreursFiltre,
            "categories" => $this->categoriesDuFoyer($foyerId),
            "enveloppes" => $isAdo ? [] : Enveloppe::query()->where("foyer_id", $foyerId)->orderBy("nom")->get(),
            "membres" => $isAdo ? [] : Membre::query()->with("user")->where("foyer_id", $foyerId)->orderBy("id")->get(),
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
            "frequences" => [
                "ponctuelle" => "Ponctuelle",
                "hebdomadaire" => "Hebdomadaire",
                "mensuelle" => "Mensuelle",
            ],
            "urlListe" => $this->urlVue($filtres, "liste"),
            "urlSemaine" => $this->urlVue($filtres, "semaine"),
            "urlExport" => $this->urlExport($filtres),
        ];

        if ($vue === "semaine") {
            $donnees["semaines"] = (clone $query)
                ->where("transactions.type", "sortie")
                ->selectRaw(
                    "date(date_transaction, 'weekday 0', '-6 days') AS semaine_debut, " .
                    "SUM(montant) AS total, COUNT(*) AS nombre",
                )
                ->groupBy("semaine_debut")
                ->orderByDesc("semaine_debut")
                ->get();
            view("transactions/index", $donnees);
            return;
        }

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $transactions = $this->appliquerTri(clone $query, $filtres["tri"], $filtres["sens"])
            ->select("transactions.*")
            ->with(["enveloppe", "categorie", "membre.user"])
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();
        $queryParams = array_filter($filtres, static fn(string $value): bool => $value !== "");
        $donnees["transactions"] = $transactions;
        $donnees["pagination"] = $this->pagination($page, $lastPage, $queryParams);

        view("transactions/index", $donnees);
    }

    public function show(string $id): void
    {
        $this->verifierRoleLecture();
        $transaction = $this->transactionDuFoyer($id);
        $isAdo = self::roleCode() === "ado";

        if ($isAdo) {
            $membreId = self::membreId(self::foyerId());
            if ((int) $transaction->membre_id !== $membreId || $transaction->type !== "sortie") {
                throw new ForbiddenException();
            }
        }

        view("transactions/show", [
            "title" => "Détail de la transaction",
            "transaction" => $transaction,
            "isAdo" => $isAdo,
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
            "frequences" => $this->libellesFrequences(),
        ]);
    }

    public function create(): void
    {
        $this->verifierRoleCreation();
        $foyerId = self::foyerId();
        $isAdo = self::roleCode() === "ado";
        $membreId = $isAdo ? self::membreId($foyerId) : null;

        view("transactions/form", [
            "title" => "Ajouter une transaction",
            "transaction" => null,
            "action" => "/transactions",
            "isAdo" => $isAdo,
            "isPersonnelle" => $isAdo,
            "solde" => $membreId === null ? null : $this->soldeMembre($membreId, $foyerId),
            "categories" => $this->categoriesDuFoyer($foyerId),
            "enveloppes" => $isAdo ? [] : Enveloppe::query()->where("foyer_id", $foyerId)->orderBy("nom")->get(),
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
            "frequences" => $this->libellesFrequences(),
            "dateDefaut" => date("Y-m-d"),
        ]);
    }

    public function store(): void
    {
        $this->verifierRoleCreation();

        if (SoumissionService::dejaTraitee()) {
            FlashService::add("info", t("offline.duplicate"));
            redirect_to(SoumissionService::retour());
        }

        $foyerId = self::foyerId();
        $isAdo = self::roleCode() === "ado";
        $membreId = $isAdo ? self::membreId($foyerId) : null;
        $data = $this->input();

        if ($isAdo) {
            $data["type"] = "sortie";
            $data["enveloppe_id"] = "";
        }

        $errors = $this->valider($data, $foyerId, $isAdo);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/transactions/create");
        }

        $attributs = $this->attributs($data, $foyerId, $membreId);
        if ($isAdo) {
            $cree = Capsule::connection()->transaction(function () use ($attributs, $data, $foyerId, $membreId): bool {
                if ((float) $data["montant"] > $this->soldeMembre($membreId, $foyerId)) {
                    return false;
                }

                Transaction::query()->create($attributs);
                return true;
            });

            if (!$cree) {
                FlashService::withInput($data, [
                    "montant" => "Solde insuffisant pour effectuer cette dépense.",
                ]);
                redirect_to("/transactions/create");
            }
        } else {
            Transaction::query()->create($attributs);
        }

        SoumissionService::consommer();
        FlashService::add("success", "La transaction a été créée.");
        redirect_to("/transactions");
    }

    public function edit(string $id): void
    {
        $this->verifierRoleParent();
        $transaction = $this->transactionDuFoyer($id);
        $isPersonnelle = $transaction->membre_id !== null;

        view("transactions/form", [
            "title" => "Modifier une transaction",
            "transaction" => $transaction,
            "action" => "/transactions/{$transaction->id}",
            "isAdo" => false,
            "isPersonnelle" => $isPersonnelle,
            "solde" => null,
            "categories" => $this->categoriesDuFoyer(self::foyerId()),
            "enveloppes" => $isPersonnelle
                ? []
                : Enveloppe::query()->where("foyer_id", self::foyerId())->orderBy("nom")->get(),
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
            "frequences" => $this->libellesFrequences(),
            "dateDefaut" => date("Y-m-d"),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifierRoleParent();
        $foyerId = self::foyerId();
        $transaction = $this->transactionDuFoyer($id);
        $isPersonnelle = $transaction->membre_id !== null;
        $data = $this->input();

        if ($isPersonnelle) {
            $data["type"] = "sortie";
            $data["enveloppe_id"] = "";
        }

        $errors = $this->valider($data, $foyerId, $isPersonnelle);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/transactions/{$transaction->id}/edit");
        }

        $membreId = $isPersonnelle ? (int) $transaction->membre_id : null;
        $attributs = $this->attributs($data, $foyerId, $membreId);
        unset($attributs["auteur_id"]);

        if ($isPersonnelle) {
            if ($membreId === null) {
                throw new ModelNotFoundException();
            }

            $misAJour = Capsule::connection()->transaction(function () use (
                $transaction,
                $attributs,
                $foyerId,
                $membreId,
                $data,
            ): bool {
                $courante = Transaction::query()
                    ->where("foyer_id", $foyerId)
                    ->lockForUpdate()
                    ->findOrFail($transaction->id);
                $soldeApres = $this->soldeMembre($membreId, $foyerId)
                    + (float) $courante->montant
                    - (float) $data["montant"];

                if ($soldeApres < 0) {
                    return false;
                }

                $courante->update($attributs);
                return true;
            });

            if (!$misAJour) {
                FlashService::withInput($data, [
                    "montant" => "Cette modification rendrait le solde de l'ado négatif.",
                ]);
                redirect_to("/transactions/{$transaction->id}/edit");
            }
        } else {
            $transaction->update($attributs);
        }

        FlashService::add("success", "La transaction a été mise à jour.");
        redirect_to("/transactions");
    }

    public function destroy(string $id): void
    {
        $this->verifierRoleParent();
        $transaction = $this->transactionDuFoyer($id);

        Capsule::connection()->transaction(static function () use ($transaction): void {
            $transaction->delete();

            AuditService::enregistrer(
                AuditService::SUPPRESSION_TRANSACTION,
                "transactions",
                (int) $transaction->id,
                "Suppression logique (corbeille) : "
                    . $transaction->type . " "
                    . number_format((float) $transaction->montant, 2, ",", " "),
            );
        });

        FlashService::add("success", "La transaction a été déplacée dans la corbeille.");
        redirect_to("/transactions");
    }

    private function appliquerTri(Builder $query, string $tri, string $sens): Builder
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
                $query->leftJoin("categories", "transactions.categorie_id", "=", "categories.id")
                    ->orderBy("categories.nom", $direction);
                break;
            case "enveloppe":
                $query->leftJoin("enveloppes", "transactions.enveloppe_id", "=", "enveloppes.id")
                    ->orderBy("enveloppes.nom", $direction);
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

    private function requeteFoyer(int $foyerId, array $filtres, bool $isAdo): Builder
    {
        $query = Transaction::query()->where("transactions.foyer_id", $foyerId);
        if ($isAdo) {
            $query->where("transactions.membre_id", self::membreId($foyerId))
                ->where("transactions.type", "sortie");
        }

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

    /** @return array{0: array<string, string>, 1: array<int, string>, 2: string, 3: int} */
    private function filtres(int $foyerId, bool $isAdo): array
    {
        $erreurs = [];
        $vueBrute = $_GET["vue"] ?? "liste";
        $vue = "liste";
        if (!is_string($vueBrute)) {
            $erreurs[] = "Le mode d'affichage est invalide.";
        } elseif ($vueBrute !== "" && !in_array($vueBrute, ["liste", "semaine"], true)) {
            $erreurs[] = "Le mode d'affichage est invalide.";
        } elseif ($vueBrute === "semaine") {
            $vue = "semaine";
        }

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

        foreach ($regles as $champ => $regle) {
            $valeur = $_GET[$champ] ?? "";
            if (!is_string($valeur)) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }
            $valeur = trim($valeur);
            if ($valeur === "") {
                continue;
            }

            $validation = ValidationService::validate([$champ => $valeur], [$champ => $regle]);
            if (isset($validation[$champ])) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }
            $filtres[$champ] = $valeur;
        }

        $colonnesTri = [
            "date_transaction",
            "montant",
            "type",
            "description",
            "categorie",
            "enveloppe",
            "membre",
        ];
        $triBrut = $_GET["tri"] ?? "date_transaction";
        $sensBrut = $_GET["sens"] ?? "desc";
        if (!is_string($triBrut) || !in_array($triBrut, $colonnesTri, true)) {
            $erreurs[] = "Le tri demandé est invalide.";
        } else {
            $filtres["tri"] = $triBrut;
        }
        if (!is_string($sensBrut) || !in_array($sensBrut, ["asc", "desc"], true)) {
            $erreurs[] = "Le sens du tri est invalide.";
        } else {
            $filtres["sens"] = $sensBrut;
        }

        $pageBrute = $_GET["page"] ?? "1";
        $page = 1;
        if (!is_string($pageBrute)
            || ValidationService::validate(["page" => $pageBrute], ["page" => "required|integer|between:1,100000"]) !== []
        ) {
            $erreurs[] = "Le numéro de page est invalide.";
        } else {
            $page = (int) $pageBrute;
        }

        if ($filtres["du"] !== "" && $filtres["au"] !== "" && $filtres["du"] > $filtres["au"]) {
            $erreurs[] = "La date de début doit précéder la date de fin.";
            $filtres["du"] = "";
            $filtres["au"] = "";
        }

        if ($filtres["enveloppe_id"] !== ""
            && ($isAdo || !Enveloppe::query()
                ->where("foyer_id", $foyerId)
                ->whereKey((int) $filtres["enveloppe_id"])
                ->exists())
        ) {
            $erreurs[] = "Le filtre d'enveloppe est invalide.";
            $filtres["enveloppe_id"] = "";
        }

        if ($filtres["categorie_id"] !== ""
            && !Categorie::query()
                ->whereKey((int) $filtres["categorie_id"])
                ->where(static function ($query) use ($foyerId): void {
                    $query->whereNull("foyer_id")->orWhere("foyer_id", $foyerId);
                })
                ->exists()
        ) {
            $erreurs[] = "Le filtre de catégorie est invalide.";
            $filtres["categorie_id"] = "";
        }

        if ($filtres["membre_id"] !== ""
            && ($isAdo || !Membre::query()
                ->where("foyer_id", $foyerId)
                ->whereKey((int) $filtres["membre_id"])
                ->exists())
        ) {
            $erreurs[] = "Le filtre de membre est invalide.";
            $filtres["membre_id"] = "";
        }

        if (($isAdo || $vue === "semaine") && $filtres["type"] !== "" && $filtres["type"] !== "sortie") {
            $erreurs[] = "Cette vue affiche uniquement les dépenses.";
        }
        if ($isAdo || $vue === "semaine") {
            $filtres["type"] = "sortie";
        }

        return [$filtres, $erreurs, $vue, $page];
    }

    /** @param array<string, string> $data
     *  @return array<string, string>
     */
    private function valider(array $data, int $foyerId, bool $isPersonnelle): array
    {
        $regles = [
            "type" => "required|in:entree,sortie",
            "montant" => "required|numeric|positive",
            "frequence" => "required|in:ponctuelle,hebdomadaire,mensuelle",
            "date_transaction" => "required|date",
            "description" => "max:255",
            "categorie_id" => "required|integer",
        ];
        if (!$isPersonnelle) {
            $regles["enveloppe_id"] = "required|integer";
        }

        $erreurs = ValidationService::validate($data, $regles);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $categorieValide = Categorie::query()
            ->whereKey((int) $data["categorie_id"])
            ->where("type", $data["type"])
            ->where(static function ($query) use ($foyerId): void {
                $query->whereNull("foyer_id")->orWhere("foyer_id", $foyerId);
            })
            ->exists();
        if (!$categorieValide) {
            $erreurs["categorie_id"] = "Choisissez une catégorie de ce type disponible pour votre foyer.";
        }

        if (!$isPersonnelle && !Enveloppe::query()
            ->where("foyer_id", $foyerId)
            ->whereKey((int) $data["enveloppe_id"])
            ->exists()
        ) {
            $erreurs["enveloppe_id"] = "Choisissez une enveloppe de votre foyer.";
        }

        return $erreurs;
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $data = [];
        foreach (["type", "montant", "frequence", "date_transaction", "description", "enveloppe_id", "categorie_id"] as $champ) {
            $valeur = $_POST[$champ] ?? "";
            $data[$champ] = is_string($valeur) ? trim($valeur) : "";
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function attributs(array $data, int $foyerId, ?int $membreId): array
    {
        return [
            "foyer_id" => $foyerId,
            "type" => $data["type"],
            "montant" => (float) $data["montant"],
            "frequence" => $data["frequence"],
            "description" => $data["description"] === "" ? null : $data["description"],
            "date_transaction" => $data["date_transaction"],
            "enveloppe_id" => $membreId === null ? (int) $data["enveloppe_id"] : null,
            "categorie_id" => (int) $data["categorie_id"],
            "membre_id" => $membreId,
            "auteur_id" => AuthService::id(),
        ];
    }

    private function transactionDuFoyer(string $id): Transaction
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        $transaction = Transaction::query()
            ->with(["enveloppe", "categorie", "membre.user", "auteur"])
            ->where("foyer_id", self::foyerId())
            ->findOrFail((int) $id);

        if ($transaction->membre_id !== null
            && !Membre::query()
                ->where("foyer_id", self::foyerId())
                ->whereKey($transaction->membre_id)
                ->exists()
        ) {
            throw new ModelNotFoundException();
        }

        return $transaction;
    }

    /** @return Collection<int, Categorie> */
    private function categoriesDuFoyer(int $foyerId): Collection
    {
        return Categorie::query()
            ->where(static function ($query) use ($foyerId): void {
                $query->whereNull("foyer_id")->orWhere("foyer_id", $foyerId);
            })
            ->orderBy("type")
            ->orderBy("nom")
            ->get();
    }

    private function soldeMembre(int $membreId, int $foyerId): float
    {
        return (float) (Capsule::table("v_solde_membres")
            ->where("foyer_id", $foyerId)
            ->where("membre_id", $membreId)
            ->value("solde") ?? 0);
    }

    private static function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    private static function membreId(int $foyerId): int
    {
        $membreId = AuthService::user()["membre_id"] ?? null;
        if (!is_numeric($membreId)
            || (int) $membreId < 1
            || !Membre::query()->where("foyer_id", $foyerId)->whereKey((int) $membreId)->exists()
        ) {
            throw new ModelNotFoundException();
        }

        return (int) $membreId;
    }

    private static function roleCode(): string
    {
        $role = AuthService::user()["role"] ?? null;
        return is_string($role) ? $role : "";
    }

    private function verifierRoleLecture(): void
    {
        if (!in_array(self::roleCode(), ["parent_principal", "coparent", "ado"], true)) {
            throw new ForbiddenException();
        }
    }

    private function verifierRoleCreation(): void
    {
        $this->verifierRoleLecture();
    }

    private function verifierRoleParent(): void
    {
        if (!in_array(self::roleCode(), ["parent_principal", "coparent"], true)) {
            throw new ForbiddenException();
        }
    }

    /** @return array<string, string> */
    private function libellesFrequences(): array
    {
        return [
            "ponctuelle" => "Ponctuelle",
            "hebdomadaire" => "Hebdomadaire",
            "mensuelle" => "Mensuelle",
        ];
    }

    private function urlVue(array $filtres, string $vue): string
    {
        if ($vue === "semaine" && ($filtres["type"] ?? "") === "entree") {
            $filtres["type"] = "";
        }

        $query = array_filter($filtres, static fn(string $value): bool => $value !== "");
        if ($vue === "semaine") {
            $query["vue"] = "semaine";
        }

        return "/transactions" . ($query === [] ? "" : "?" . http_build_query($query));
    }

    private function urlExport(array $filtres): string
    {
        $query = array_filter($filtres, static fn(string $value): bool => $value !== "");

        return "/transactions/export" . ($query === [] ? "" : "?" . http_build_query($query));
    }

    private function pagination(int $page, int $lastPage, array $query): array
    {
        $debut = max(1, $page - 2);
        $fin = min($lastPage, $page + 2);
        $pages = range($debut, $fin);
        $pageUrls = [];

        foreach ($pages as $number) {
            $pageUrls[$number] = $this->urlPage($number, $query);
        }

        return [
            "currentPage" => $page,
            "lastPage" => $lastPage,
            "pages" => $pages,
            "previousUrl" => $page > 1 ? $this->urlPage($page - 1, $query) : null,
            "nextUrl" => $page < $lastPage ? $this->urlPage($page + 1, $query) : null,
            "pageUrls" => $pageUrls,
        ];
    }

    private function urlPage(int $page, array $query): string
    {
        $query["page"] = (string) $page;

        return "/transactions?" . http_build_query($query);
    }
}
