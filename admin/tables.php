<?php
// Describes each table the dashboard can manage: column => [label, input type]
// Only these names can ever appear in the SQL, never names typed by a visitor
$link = ['title' => ['Title', 'text'], 'link' => ['Link', 'link'], 'position' => ['Position', 'number']];

$tables = [
    'pages' => ['perm' => 'content.manage', 'label' => 'Pages', 'admin_only' => false, 'fields' => [
        'slug' => ['Short name (URL)', 'slug'], 'title' => ['Title', 'text'], 'content' => ['Content', 'textarea']]],
    'news' => ['perm' => 'content.manage', 'label' => 'News', 'admin_only' => false, 'fields' => [
        'title' => ['Title', 'text'], 'body' => ['Body', 'textarea']]],
    'faculties' => ['perm' => 'faculties.manage', 'label' => 'Faculties', 'admin_only' => false,
        'delete' => false, 'identifier' => 'code', 'fields' => [
        'name' => ['Name', 'text'], 'description' => ['Description', 'textarea'],
        'status' => ['Status', 'choice', ['active' => 'Active', 'inactive' => 'Inactive']]]],
    'departments' => ['perm' => 'departments.manage', 'label' => 'Departments', 'admin_only' => false,
        'delete' => false, 'identifier' => 'code', 'fields' => [
        'faculty_id' => ['Faculty', 'faculty'], 'name' => ['Name', 'text'],
        'status' => ['Status', 'choice', ['active' => 'Active', 'inactive' => 'Inactive']]]],
    'menu'          => ['perm' => 'menus.manage', 'label' => 'Menu', 'admin_only' => true, 'fields' => $link],
    'sidebar_links' => ['perm' => 'menus.manage', 'label' => 'Quick links', 'admin_only' => true, 'fields' => $link + [
        'description' => ['Short description', 'text'],
        'category' => ['Category', 'choice', ['academic' => 'Academic', 'services' => 'Student services', 'university' => 'University', 'staff' => 'Staff']],
        'is_active' => ['Active', 'choice', ['yes' => 'Yes', 'no' => 'No']],
        'visibility' => ['Who can see it', 'choice', ['everyone' => 'Everyone', 'logged_in' => 'Logged-in users', 'staff' => 'Editors and admins']]]],
    'settings' => ['perm' => 'settings.manage', 'label' => 'Settings', 'admin_only' => true, 'key' => 'name',
        'add' => false, 'delete' => false, 'fields' => ['value' => ['Value', 'text']]],
    'messages' => ['perm' => 'messages.view', 'label' => 'Messages', 'admin_only' => false, 'add' => false, 'edit' => false,
        'fields' => ['name' => ['Name', 'text'], 'email' => ['Email', 'text'], 'message' => ['Message', 'textarea']]],
];
