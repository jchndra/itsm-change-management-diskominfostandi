@props(['title' => null])

<title>{{ filled($title) ? trim((string) $title) : '' }}</title>
