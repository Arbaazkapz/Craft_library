<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $lists = json_decode(file_get_contents(database_path('catalogue.json')), true);
            foreach ($lists as $craft => [$name,$lessons,$titles]) {
                $c = DB::table('categories')->where('craft', $craft)->value('id') ?? DB::table('categories')->insertGetId(compact('craft', 'name'));
                foreach (['Foundations' => $lessons, 'Designs' => $titles] as $section => $items) {
                    $key = ['category_id' => $c, 'name' => $section];
                    $sub = DB::table('subcategories')->where($key)->value('id') ?? DB::table('subcategories')->insertGetId($key);
                    foreach ($items as $title) {
                        $slug = Str::slug("$craft $title");
                        if (DB::table('projects')->where('slug', $slug)->exists()) {
                            continue;
                        }
                        $id = DB::table('projects')->insertGetId(['slug' => $slug, 'foundation' => $section === 'Foundations', 'created_at' => now()]);
                        DB::table('versions')->insert(['project_id' => $id, 'title' => $title, 'revision' => 1, 'subcategory_id' => $sub, 'created_at' => now()]);
                    }
                }
            }
        });
    }
}
