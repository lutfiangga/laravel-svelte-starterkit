<?php

namespace App\Services;

use App\Models\User;

class MenuService
{
    /**
     * The sidebar from config/admin.php, reduced to what this user may open.
     *
     * @return list<array{label: string, icon: string, items: list<array{label: string, href: string}>}>
     */
    public function for(User $user): array
    {
        $menu = [];

        foreach (config('admin.menu') as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (! isset($item['permission']) || $user->can($item['permission'])) {
                    $items[] = ['label' => $item['label'], 'href' => route($item['route'], $item['query'] ?? [], false)];
                }
            }

            if ($items !== []) {
                $menu[] = ['label' => $group['label'], 'icon' => $group['icon'], 'items' => $items];
            }
        }

        return $menu;
    }
}
