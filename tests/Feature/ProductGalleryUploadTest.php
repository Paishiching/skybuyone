<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductGalleryUploadTest extends TestCase
{
    public function test_gallery_plugin_submits_every_selected_file(): void
    {
        $plugin = file_get_contents(base_path(
            'public/superadmin/assets/plugins/Drag-And-Drop/dist/imageuploadify.min.js'
        ));

        // Plugin er nija submit handler-e shob gallery file (totalFiles) native input-e sync kore.
        $this->assertStringContainsString('dt.items.add(totalFiles[i].file)', $plugin);
        $this->assertStringContainsString('self.files = dt.files', $plugin);

        // XHRsubmit ar nei — native submit-i chalbe, tai validation error dekha jay.
        $this->assertStringNotContainsString('new XMLHttpRequest()', $plugin);
        $this->assertStringNotContainsString('window.location.replace(xhr.responseURL)', $plugin);
        $this->assertStringNotContainsString('$(inputs[index]).getAttribute("type")', $plugin);

        // Views ar native submit diye plugin ke bypass kore na.
        foreach (['create', 'edit'] as $view) {
            $html = file_get_contents(resource_path("views/superadmin/products/{$view}.blade.php"));
            $this->assertStringNotContainsString('productForm.submit()', $html);
        }

        // Cache-busted plugin load, na hole purano JS browser cache-e thakbe.
        $layout = file_get_contents(resource_path('views/layouts/superadmin/app.blade.php'));
        $this->assertStringContainsString('imageuploadify.min.js?v=3', $layout);
    }

    public function test_existing_gallery_images_can_be_removed_from_edit_form(): void
    {
        $view = file_get_contents(resource_path('views/superadmin/products/edit.blade.php'));

        // Ager gallery image-er upore red cross + form field.
        $this->assertStringContainsString('name="remove_gallery_images[]"', $view);
        $this->assertStringContainsString('gallery-remove-btn', $view);
        $this->assertStringContainsString('gallery-removed-badge', $view);
        $this->assertStringNotContainsString('removal ekhane support kora hoyni', $view);

        $controller = file_get_contents(app_path('Http/Controllers/SuperAdmin/ProductController.php'));

        // Controller remove_gallery_images tick gulo delete kore, file-o moche.
        $this->assertStringContainsString("'remove_gallery_images'", $controller);
        $this->assertStringContainsString("\$product->productImages()->whereIn('id', \$removeGalleryIds)", $controller);
        $this->assertStringContainsString('$pathsToDelete[] = $galleryImage->image_path;', $controller);
    }
}
