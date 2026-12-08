@php($data = $screen === 'child-profile' ? ['student' => $parentData['student']] : ($parentData[$screen] ?? []))
@include('portal.partials.parent-' . $screen, ['data' => $data])
