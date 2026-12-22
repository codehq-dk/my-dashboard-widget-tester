<?php

namespace CodeHqDk\MyDashboard\WidgetTester\Assets;

use CodeHqDk\MyDashboard\Interfaces\WidgetProvider;
use CodeHqDk\MyDashboard\WidgetTester\ProjectPaths;

class AssetsImporter
{
    private const string MANIFEST_PATH_AND_FILENAME = '/public/assets/manifest.json';

    private ?string $css_name = null;
    private ?string $js_name = null;


    public function __construct(
        private WidgetProvider $widget_provider,
        private ProjectPaths $project_path,
        private bool $local_asset = true
    ) {
    }

    public function getCssName(): ?string
    {
        return $this->css_name;
    }

    public function getJsName(): ?string
    {
        return $this->js_name;
    }

    public function import(): void
    {
        $this->css_name = null;
        $this->js_name = null;

        $project_root = $this->project_path->getProjectPath();
        if ($this->local_asset) {
            $manifest = $this->readManifest($project_root . self::MANIFEST_PATH_AND_FILENAME);
            [$this->css_name, $this->js_name] = $this->getCssAndJsNames($manifest);
            return;
        }

        $package_path = $this->getWidgetPackagePath($project_root);
        $source_assets_path = $this->getSourceAssetsPath($package_path);
        $widget_type_id = $this->getWidgetTypeId();
        $source_widget_assets_path = $this->getWidgetAssetsPath($source_assets_path, $widget_type_id);
        $destination_path = $project_root . '/public/assets/widgets/' . $widget_type_id;
        $manifest = $this->readManifest($package_path . self::MANIFEST_PATH_AND_FILENAME);
        [$css_name, $js_name] = $this->getCssAndJsNames($manifest);

        if (!is_dir($destination_path) && !mkdir($destination_path, 0777, true) && !is_dir($destination_path)) {
            throw new \RuntimeException(sprintf('Unable to create widget asset directory: %s', $destination_path));
        }

        $manifest = $this->copyManifestAssets($manifest, $source_assets_path, $destination_path, $widget_type_id);
        $manifest_path = $destination_path . '/manifest.json';
        $manifest_contents = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (file_put_contents($manifest_path, $manifest_contents) === false) {
            throw new \RuntimeException(sprintf('Unable to write widget asset manifest: %s', $manifest_path));
        }

        $this->copyAssetDirectory($source_widget_assets_path, $destination_path, 'images', 'image');
        $this->copyAssetDirectory($source_widget_assets_path, $destination_path, 'icon', 'icon');

        $widget_asset_prefix = 'widgets/' . $widget_type_id . '/';
        $this->css_name = str_starts_with($css_name, $widget_asset_prefix)
            ? substr($css_name, strlen($widget_asset_prefix))
            : $css_name;
        $this->js_name = str_starts_with($js_name, $widget_asset_prefix)
            ? substr($js_name, strlen($widget_asset_prefix))
            : $js_name;
    }

    private function getWidgetTypeId(): string
    {
        $widget_type_classname = $this->widget_provider->returnWidgetType();
        $widget_type_id = $widget_type_classname::getTypeId();

        if ($widget_type_id === '' || $widget_type_id === '.' || $widget_type_id === '..'
            || str_contains($widget_type_id, '/') || str_contains($widget_type_id, '\\')) {
            throw new \RuntimeException('The widget type ID must be a valid directory name.');
        }

        return $widget_type_id;
    }

    private function getWidgetPackagePath(string $project_root): string
    {
        $package_vendor = $this->widget_provider->returnComposerPackageVendorName();
        $package_name = $this->widget_provider->returnComposerPackageName();

        if ($package_vendor === '' || $package_vendor === '.' || $package_vendor === '..'
            || $package_name === '' || $package_name === '.' || $package_name === '..'
            || str_contains($package_vendor, '/') || str_contains($package_vendor, '\\')
            || str_contains($package_name, '/') || str_contains($package_name, '\\')) {
            throw new \RuntimeException('The widget provider must return valid Composer package coordinates.');
        }

        return $project_root . '/vendor/' . $package_vendor . '/' . $package_name;
    }

    private function readManifest(string $manifest_path): array
    {
        if (!is_file($manifest_path)) {
            throw new \RuntimeException(sprintf('Widget asset manifest not found: %s', $manifest_path));
        }

        $manifest_contents = file_get_contents($manifest_path);
        if ($manifest_contents === false) {
            throw new \RuntimeException(sprintf('Unable to read widget asset manifest: %s', $manifest_path));
        }

        try {
            $manifest = json_decode($manifest_contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException(sprintf('Invalid widget asset manifest: %s', $manifest_path), 0, $exception);
        }

        if (!is_array($manifest)) {
            throw new \RuntimeException(sprintf('Widget asset manifest must contain a JSON object: %s', $manifest_path));
        }

        return $manifest;
    }

    private function getSourceAssetsPath(string $package_path): string
    {
        $source_assets_path = realpath($package_path . '/public/assets');
        if ($source_assets_path === false) {
            throw new \RuntimeException(sprintf('Widget public assets directory not found: %s/public/assets', $package_path));
        }

        return $source_assets_path;
    }

    private function getWidgetAssetsPath(string $source_assets_path, string $widget_type_id): string
    {
        $widget_assets_path = realpath($source_assets_path . '/widgets/' . $widget_type_id);
        if ($widget_assets_path === false
            || !str_starts_with($widget_assets_path, $source_assets_path . DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException(sprintf('Widget public assets directory not found: %s/widgets/%s', $source_assets_path, $widget_type_id));
        }

        return $widget_assets_path;
    }

    private function getCssAndJsNames(array $manifest): array
    {
        $expected_entry_name = $this->normalizeAssetName($this->getWidgetTypeId() . '-widget');
        $vite_entry = null;
        foreach ($manifest as $key => $entry) {
            if (!is_array($entry) || empty($entry['isEntry'])) {
                continue;
            }

            $entry_name = $entry['name']
                ?? pathinfo($entry['src'] ?? (string) $key, PATHINFO_FILENAME);
            if ($this->normalizeAssetName($entry_name) === $expected_entry_name) {
                if ($vite_entry !== null) {
                    throw new \RuntimeException('Widget asset manifest contains more than one matching entry.');
                }
                $vite_entry = $entry;
            }
        }

        if ($vite_entry !== null) {
            $js_name = $vite_entry['file'] ?? null;
            $css_names = $vite_entry['css'] ?? [];
            $this->validateManifestAssetPath($js_name);
            if (!is_array($css_names) || $css_names === []) {
                throw new \RuntimeException('Widget asset manifest entry must contain at least one CSS file.');
            }
            foreach ($css_names as $css_name) {
                $this->validateManifestAssetPath($css_name);
            }

            return [$css_names[0], $js_name];
        }

        // Keep support for the legacy flat manifest used by older local builds.
        $css_name = null;
        $js_name = null;
        foreach ($manifest as $asset_path) {
            $this->validateManifestAssetPath($asset_path);

            $asset_extension = strtolower(pathinfo($asset_path, PATHINFO_EXTENSION));
            if ($asset_extension === 'css') {
                if ($css_name !== null) {
                    throw new \RuntimeException('Widget asset manifest contains more than one CSS file.');
                }
                $css_name = $asset_path;
            } elseif ($asset_extension === 'js') {
                if ($js_name !== null) {
                    throw new \RuntimeException('Widget asset manifest contains more than one JavaScript file.');
                }
                $js_name = $asset_path;
            }
        }

        if ($css_name === null || $js_name === null) {
            throw new \RuntimeException('Widget asset manifest must contain one CSS file and one JavaScript file.');
        }

        return [$css_name, $js_name];
    }

    private function normalizeAssetName(string $name): string
    {
        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $name));
    }

    private function validateManifestAssetPath(mixed $asset_path): void
    {
        if (!is_string($asset_path) || $asset_path === '' || str_starts_with($asset_path, '/')
            || str_contains($asset_path, '\\')
            || in_array('..', explode('/', $asset_path), true)) {
            throw new \RuntimeException('Widget asset manifest contains an invalid asset path.');
        }
    }

    private function copyManifestAssets(
        array $manifest,
        string $source_assets_path,
        string $destination_path,
        string $widget_type_id
    ): array
    {
        foreach ($manifest as &$entry) {
            if (!is_array($entry)) {
                throw new \RuntimeException('Widget asset manifest contains an invalid entry.');
            }

            foreach (['file', 'css', 'assets'] as $asset_field) {
                if (!array_key_exists($asset_field, $entry)) {
                    continue;
                }

                if ($asset_field === 'file') {
                    $entry[$asset_field] = $this->copyManifestAsset(
                        $entry[$asset_field], $source_assets_path, $destination_path, $widget_type_id
                    );
                    continue;
                }

                if (!is_array($entry[$asset_field])) {
                    throw new \RuntimeException(sprintf('Widget asset manifest field "%s" must be an array.', $asset_field));
                }
                foreach ($entry[$asset_field] as &$asset_path) {
                    $asset_path = $this->copyManifestAsset(
                        $asset_path, $source_assets_path, $destination_path, $widget_type_id
                    );
                }
                unset($asset_path);
            }
        }
        unset($entry);

        return $manifest;
    }

    private function copyManifestAsset(
        mixed $asset_path,
        string $source_assets_path,
        string $destination_path,
        string $widget_type_id
    ): string {
        $this->validateManifestAssetPath($asset_path);
        $source_path = realpath($source_assets_path . '/' . $asset_path);
        if ($source_path === false || !str_starts_with($source_path, $source_assets_path . DIRECTORY_SEPARATOR)
            || !is_file($source_path)) {
            throw new \RuntimeException(sprintf('Widget asset file not found or outside public/assets: %s', $asset_path));
        }

        $widget_asset_prefix = 'widgets/' . $widget_type_id . '/';
        $relative_asset_path = str_starts_with($asset_path, $widget_asset_prefix)
            ? substr($asset_path, strlen($widget_asset_prefix))
            : $asset_path;
        $target_path = $destination_path . '/' . $relative_asset_path;
        $target_directory = dirname($target_path);
        if (!is_dir($target_directory) && !mkdir($target_directory, 0777, true) && !is_dir($target_directory)) {
            throw new \RuntimeException(sprintf('Unable to create widget asset directory: %s', $target_directory));
        }

        if (!copy($source_path, $target_path)) {
            throw new \RuntimeException(sprintf('Unable to copy widget asset: %s', $asset_path));
        }

        return $relative_asset_path;
    }

    private function copyAssetDirectory(
        string $source_assets_path,
        string $destination_path,
        string $directory_name,
        string $asset_name
    ): void
    {
        $source_directory_path = $source_assets_path . '/' . $directory_name;
        if (is_dir($source_directory_path)) {
            $resolved_directory_path = realpath($source_directory_path);
            if ($resolved_directory_path === false
                || !str_starts_with($resolved_directory_path, $source_assets_path . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException(sprintf('Widget %s directory must be inside public/assets.', $directory_name));
            }

            $this->copyAssetFiles(
                $resolved_directory_path,
                $destination_path . '/' . $directory_name,
                $directory_name,
                $asset_name
            );
        }
    }

    private function copyAssetFiles(
        string $source_path,
        string $destination_path,
        string $directory_name,
        string $asset_name
    ): void
    {
        if (!is_dir($destination_path) && !mkdir($destination_path, 0777, true) && !is_dir($destination_path)) {
            throw new \RuntimeException(sprintf('Unable to create widget asset directory: %s', $destination_path));
        }

        $entries = scandir($source_path);
        if ($entries === false) {
            throw new \RuntimeException(sprintf('Unable to read widget %s directory: %s', $directory_name, $source_path));
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $source_entry = $source_path . '/' . $entry;
            if (is_link($source_entry)) {
                throw new \RuntimeException(sprintf('Widget %s directory contains a symbolic link: %s', $directory_name, $source_entry));
            }

            if (is_dir($source_entry)) {
                continue;
            }

            if (is_file($source_entry)) {
                if (!copy($source_entry, $destination_path . '/' . $entry)) {
                    throw new \RuntimeException(sprintf('Unable to copy widget %s: %s', $asset_name, $source_entry));
                }
            } else {
                throw new \RuntimeException(sprintf('Unsupported entry in widget %s directory: %s', $directory_name, $source_entry));
            }
        }
    }

    public function isLocalAssets(): bool
    {
        return $this->local_asset;
    }
}