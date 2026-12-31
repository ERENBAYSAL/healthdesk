@props(['action', 'method' => 'DELETE', 'label' => null, 'title' => null, 'message' => null])

<x-confirm-action
    :action="$action"
    :method="$method"
    :label="$label ?? __('admin.delete')"
    :title="$title ?? __('admin.confirm_delete_title')"
    :message="$message ?? __('admin.confirm_delete')"
    :trigger="$attributes->get('class', 'hd-btn-sm hd-btn-sm--danger')"
/>
