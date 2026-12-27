<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Tag;

final class TagController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $filterType = isset($_GET['type']) && in_array((string)$_GET['type'], Tag::ALLOWED_TYPES, true)
            ? (string)$_GET['type']
            : null;
        render('admin/tags/index', [
            'title' => lang('seo_tags_management'),
            'tags' => Tag::all($filterType),
            'filterType' => $filterType,
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireAdmin();
        render('admin/tags/form', [
            'title' => lang('add_tag'),
            'isEdit' => false,
            'tag' => ['type' => 'mode', 'name' => '', 'slug' => '', 'h1' => '', 'seo_title' => '', 'seo_description' => '', 'seo_text' => ''],
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/tags/create');
        }
        $type = in_array((string)($_POST['type'] ?? ''), Tag::ALLOWED_TYPES, true) ? (string)$_POST['type'] : 'mode';
        $data = [
            'type' => $type,
            'name' => trim((string)($_POST['name'] ?? '')),
            'slug' => trim((string)($_POST['slug'] ?? '')),
            'h1' => trim((string)($_POST['h1'] ?? '')),
            'seo_title' => trim((string)($_POST['seo_title'] ?? '')),
            'seo_description' => trim((string)($_POST['seo_description'] ?? '')),
            'seo_text' => trim((string)($_POST['seo_text'] ?? '')),
        ];
        if ($data['name'] === '' || $data['h1'] === '' || $data['seo_title'] === '') {
            flash('error', lang('required_fields_empty'));
            redirect('/admin/tags/create');
        }
        Tag::create($data);
        flash('success', lang('tag_created'));
        redirect('/admin/tags');
    }

    /** @param array<string, string> $params */
    public function showEdit(array $params): void
    {
        Auth::requireAdmin();
        $tag = Tag::findById((int)($params['id'] ?? 0));
        if ($tag === null) {
            flash('error', lang('page_not_found'));
            redirect('/admin/tags');
        }
        render('admin/tags/form', [
            'title' => lang('edit_tag'),
            'isEdit' => true,
            'tag' => $tag,
        ]);
    }

    /** @param array<string, string> $params */
    public function update(array $params): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/tags');
        }
        $id = (int)($params['id'] ?? 0);
        if (Tag::findById($id) === null) {
            flash('error', lang('page_not_found'));
            redirect('/admin/tags');
        }
        $type = in_array((string)($_POST['type'] ?? ''), Tag::ALLOWED_TYPES, true) ? (string)$_POST['type'] : 'mode';
        Tag::update($id, [
            'type' => $type,
            'name' => trim((string)($_POST['name'] ?? '')),
            'slug' => trim((string)($_POST['slug'] ?? '')),
            'h1' => trim((string)($_POST['h1'] ?? '')),
            'seo_title' => trim((string)($_POST['seo_title'] ?? '')),
            'seo_description' => trim((string)($_POST['seo_description'] ?? '')),
            'seo_text' => trim((string)($_POST['seo_text'] ?? '')),
        ]);
        flash('success', lang('tag_updated'));
        redirect('/admin/tags');
    }

    /** @param array<string, string> $params */
    public function delete(array $params): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/tags');
        }
        Tag::delete((int)($params['id'] ?? 0));
        flash('success', lang('tag_deleted'));
        redirect('/admin/tags');
    }
}
