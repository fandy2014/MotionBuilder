<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
const accountKey = 'studio-{{ auth()->id() }}-';
function studioFetch(url, options = {}) {
    const headers = new Headers(options.headers);
    headers.set("Accept", "application/json");
    if (!["GET", "HEAD"].includes((options.method || "GET").toUpperCase())) {
        headers.set("X-CSRF-TOKEN", document.querySelector('meta[name="csrf-token"]').content);
    }
    return fetch(url, { ...options, headers }).then(response => {
        if (response.status === 401 || response.status === 419) location.assign("/login");
        return response;
    });
}
</script>
