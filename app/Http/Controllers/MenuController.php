<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->string('tab', 'menu')->toString();

        $menuQuery = Menu::query();
        if ($searchMenu = $request->string('qm')->trim()->toString()) {
            $menuQuery->where('name', 'like', "%{$searchMenu}%")
                ->orWhere('category', 'like', "%{$searchMenu}%");
        }
        $menus = $menuQuery->orderBy('category')->orderBy('name')->get();

        $packageQuery = Package::query();
        if ($searchPkg = $request->string('qp')->trim()->toString()) {
            $packageQuery->where('name', 'like', "%{$searchPkg}%")
                ->orWhere('description', 'like', "%{$searchPkg}%");
        }
        $packages = $packageQuery->latest('id')->get();

        $categories = Menu::distinct()->whereNotNull('category')->pluck('category');

        return view('menus.index', [
            'tab' => $tab,
            'menus' => $menus,
            'packages' => $packages,
            'categories' => $categories,
        ]);
    }

    public function storeMenu(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        Menu::create($validated);

        return redirect()->route('menus.index', ['tab' => 'menu'])
            ->with('success', "Menu '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateMenu(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $menu->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'menu' => $menu->only(['id', 'name', 'category', 'price']),
            ]);
        }

        return redirect()->route('menus.index', ['tab' => 'menu'])
            ->with('success', "Menu '{$menu->name}' berhasil diperbarui.");
    }

    public function destroyMenu(Menu $menu)
    {
        $name = $menu->name;
        $menu->delete();

        return redirect()->route('menus.index', ['tab' => 'menu'])
            ->with('success', "Menu '{$name}' berhasil dihapus.");
    }

    public function storePackage(Request $request)
    {
        $validated = $this->validatedPackageData($request);
        $validated['is_active'] = $request->boolean('is_active', true);
        Package::create($validated);

        return redirect()->route('menus.index', ['tab' => 'package'])
            ->with('success', "Paket Catering '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updatePackage(Request $request, Package $package)
    {
        $validated = $this->validatedPackageData($request);
        $validated['is_active'] = $request->boolean('is_active');
        $package->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'package' => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'description' => $package->description,
                    'menu_groups' => $package->menu_groups,
                    'normalized_menu_groups' => $package->normalized_menu_groups,
                    'price' => $package->price,
                    'menu_options' => $package->menu_options,
                ],
            ]);
        }

        return redirect()->route('menus.index', ['tab' => 'package'])
            ->with('success', "Paket Catering '{$package->name}' berhasil diperbarui.");
    }

    public function destroyPackage(Package $package)
    {
        $name = $package->name;
        $package->delete();

        return redirect()->route('menus.index', ['tab' => 'package'])
            ->with('success', "Paket Catering '{$name}' berhasil dihapus.");
    }

    private function validatedPackageData(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'menu_groups' => ['nullable', 'array', 'max:20'],
            'menu_groups.*' => 'required|array:name,percentage,menus',
            'menu_groups.*.name' => 'required|string|max:100',
            'menu_groups.*.percentage' => 'required|integer|min:0|max:100',
            'menu_groups.*.menus' => 'required|string|max:5000',
            'price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $menuGroups = [];
        $allMenuNames = [];

        foreach ($validated['menu_groups'] ?? [] as $index => $group) {
            $menuNames = collect(preg_split('/\R/u', $group['menus']) ?: [])
                ->map(static fn (string $menu): string => Package::normalizeMenuOption($menu))
                ->filter()
                ->values()
                ->all();

            if ($menuNames === []) {
                throw ValidationException::withMessages([
                    "menu_groups.{$index}.menus" => 'Masukkan minimal satu nama menu pada setiap kelompok.',
                ]);
            }

            if (array_filter($menuNames, static fn (string $menu): bool => mb_strlen($menu) > 255) !== []) {
                throw ValidationException::withMessages([
                    "menu_groups.{$index}.menus" => 'Nama menu tidak boleh lebih dari 255 karakter.',
                ]);
            }

            foreach ($menuNames as $menuName) {
                if (in_array($menuName, $allMenuNames, true)) {
                    throw ValidationException::withMessages([
                        "menu_groups.{$index}.menus" => 'Nama menu yang sama tidak boleh muncul lebih dari satu kali dalam paket.',
                    ]);
                }

                $allMenuNames[] = $menuName;
            }

            $menuGroups[] = [
                'name' => trim($group['name']),
                'percentage' => (int) $group['percentage'],
                'menus' => $menuNames,
            ];
        }

        $validated['menu_groups'] = $menuGroups;

        return $validated;
    }
}
