<?php

namespace App\Support;

class Permissions
{
    /** Each entry corresponds to a sidebar menu, with only its supported actions. */
    public static function modules(): array
    {
        $crud = ['view', 'add', 'edit', 'delete'];
        $readEdit = ['view', 'edit'];
        $groups = [
            'Overview' => ['dashboard' => ['Dashboard', ['view'], []]],
            'Academic management' => [
                'courses' => ['Courses', $crud, ['courses.manage']],
                'course-categories' => ['Categories', $crud, ['courses.manage']],
                'subjects' => ['Subjects', $crud, ['courses.manage']],
                'questions' => ['Question banks', $crud, ['exams.manage']],
                'students' => ['Students', $crud, ['students.manage']],
                'enrollments' => ['Enrollments', $crud, ['enrollments.manage']],
                'exam-attempts' => ['Exam attempts', ['view', 'delete'], ['exams.manage']],
                'results' => ['Results & marks', ['view', 'edit', 'delete'], ['results.manage']],
                'documents' => ['Documents', ['view', 'add', 'edit', 'delete'], ['documents.manage']],
                'hardcopy-requests' => ['Original hardcopy requests', ['view', 'edit', 'delete'], ['documents.manage']],
                'document-templates' => ['Document templates', $readEdit, ['documents.manage']],
            ],
            'Leads Management' => [
                'daily-operations' => ['Daily operations', ['view', 'add', 'edit', 'delete'], ['leads.manage']],
                'form-leads' => ['Form leads', ['view', 'edit', 'delete'], ['leads.manage']],
            ],
            'Website management' => [],
            'Administration' => [
                'payments' => ['Payments', ['view', 'add', 'edit', 'delete'], []],
                'users' => ['Staff accounts', $crud, ['users.manage']],
                'roles' => ['Roles & permissions', $crud, ['roles.manage']],
                'audit-logs' => ['Audit history', ['view', 'delete'], ['audit.view']],
                'mail-deliveries' => ['Email delivery', ['view', 'edit', 'delete'], ['settings.manage']],
            ],
            'Settings' => [],
        ];
        foreach (['pages'=>'Pages', 'homepage-sections'=>'Homepage sections', 'hero-slides'=>'Hero slides', 'notices'=>'Notices', 'jobs'=>'Job opportunities', 'gallery-albums'=>'Gallery', 'team-members'=>'Team', 'faculty-members'=>'Faculty', 'faqs'=>'FAQs', 'downloads'=>'Downloads'] as $key=>$label) {
            $groups['Website management'][$key] = [$label, $crud, ['content.manage']];
        }
        $groups['Website management']['media'] = ['Media library', ['view', 'add', 'delete'], ['content.manage']];
        foreach (['general'=>'Company & branding', 'contact'=>'Contact & social', 'homepage'=>'Homepage', 'footer'=>'Footer', 'seo'=>'SEO defaults', 'razorpay'=>'Razorpay', 'mail'=>'SMTP / email', 'learning'=>'Learning defaults'] as $key=>$label) {
            $groups['Settings']['settings.'.$key] = [$label, $readEdit, ['settings.manage']];
        }
        return $groups;
    }

    public static function allows(array $grants, string $permission): bool
    {
        if (in_array('*', $grants, true) || in_array($permission, $grants, true)) return true;
        foreach (self::modules() as $modules) {
            foreach ($modules as $module=>[$label, $actions, $legacy]) {
                if (in_array($permission, array_map(fn($action)=>$module.'.'.$action, $actions), true)) {
                    $legacy = array_filter($legacy, fn($key) => str_ends_with($permission, '.view') || !str_ends_with($key, '.view'));
                    return in_array($module.'.all', $grants, true) || count(array_intersect($grants, $legacy)) > 0;
                }
            }
        }
        return false;
    }

    public static function keys(): array
    {
        $keys = [];
        foreach (self::modules() as $modules) {
            foreach ($modules as $module=>[$label, $actions]) {
                foreach ($actions as $action) $keys[] = $module.'.'.$action;
            }
        }
        return $keys;
    }

    public static function validationKeys(): array
    {
        $keys = self::keys();
        foreach (self::modules() as $modules) foreach ($modules as $module=>[$label, $actions, $legacy]) {
            $keys = array_merge($keys, [$module.'.all'], $legacy);
        }
        return array_values(array_unique($keys));
    }
}
