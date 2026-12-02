<x-layouts.admin title="Owner only" :scope="\App\Support\AdminScope::from(request())">
    <x-admin.empty>Only the owner can manage this page.</x-admin.empty>
</x-layouts.admin>
