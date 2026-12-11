<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Builder;

final class MenuService
{
    /**
     * Retourne l'arbre du menu actif associé au rôle demandé.
     *
     * @return array<int, array{id: int, libelle: string, url: string, icone: ?string, ordre: int, enfants: array}>
     */
    public static function forRole(string $roleCode): array
    {
        $menus = Menu::query()
            ->where("actif", 1)
            ->whereHas("roles", static function (Builder $query) use ($roleCode): void {
                $query->where("roles.code", $roleCode);
            })
            ->orderBy("ordre")
            ->orderBy("id")
            ->get();

        $parParent = [];
        $ids = [];

        foreach ($menus as $menu) {
            $id = (int) $menu->id;
            $parentId = $menu->parent_id === null ? null : (int) $menu->parent_id;
            $ids[$id] = true;
            $parParent[$parentId ?? 0][] = [
                "id" => $id,
                "parent_id" => $parentId,
                "libelle" => LangService::menu((string) $menu->url, (string) $menu->libelle),
                "url" => (string) $menu->url,
                "icone" => $menu->icone === null ? null : (string) $menu->icone,
                "ordre" => (int) $menu->ordre,
            ];
        }

        $construire = static function (?int $parentId) use (&$construire, &$parParent): array {
            $resultat = [];

            foreach ($parParent[$parentId ?? 0] ?? [] as $menu) {
                $enfants = $construire($menu["id"]);

                if ($menu["url"] === "#" && $enfants === []) {
                    continue;
                }

                unset($menu["parent_id"]);
                $menu["enfants"] = $enfants;
                $resultat[] = $menu;
            }

            return $resultat;
        };

        $arbre = $construire(null);
        $parentsOrphelins = [];
        foreach ($menus as $menu) {
            $parentId = $menu->parent_id === null ? null : (int) $menu->parent_id;
            if (
                $parentId !== null
                && !isset($ids[$parentId])
                && !isset($parentsOrphelins[$parentId])
            ) {
                $parentsOrphelins[$parentId] = true;
                $arbre = array_merge($arbre, $construire($parentId));
            }
        }

        return $arbre;
    }
}
