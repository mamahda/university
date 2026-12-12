<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;

class Categories extends AdminBase
{
    public function index()
    {
        $rows = $this->db->query(
            'SELECT c.*, COUNT(e.id) events FROM event_categories c LEFT JOIN events e ON e.category_id = c.id AND e.deleted_at IS NULL
             WHERE c.deleted_at IS NULL GROUP BY c.id ORDER BY c.category_name'
        )->getResultArray();
        $edit = ($id = (int) $this->request->getGet('edit')) ? (new EventCategoryModel())->find($id) : null;

        return view('admin/categories', ['rows' => $rows, 'edit' => $edit]);
    }

    public function save()
    {
        if (! $this->validate(['category_name' => ['label' => 'Nama kategori', 'rules' => 'required|max_length[80]'], 'description' => 'permit_empty|max_length[200]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = ['category_name' => trim($this->request->getPost('category_name')), 'description' => $this->request->getPost('description') ?: null];
        $m    = new EventCategoryModel();
        ($id = (int) $this->request->getPost('id')) ? $m->update($id, $data) : $m->insert($data);
        log_activity('category.save', $data['category_name']);

        return redirect()->to('/admin/categories')->with('success', 'Kategori disimpan.');
    }

    public function delete(int $id)
    {
        if ($this->db->table('events')->where(['category_id' => $id, 'deleted_at' => null])->countAllResults()) {
            return redirect()->back()->with('error', 'Kategori masih dipakai acara, pindahkan acaranya dulu.');
        }
        (new EventCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }
}
