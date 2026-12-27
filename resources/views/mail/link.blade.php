<x-mail::message>
{{ $text }}

<x-mail::button :url="$url">
{{ $button }}
</x-mail::button>

{{ $ignore }}

<x-slot:subcopy>
Tombolnya tidak bisa diklik? Salin alamat ini ke browser: [{{ $url }}]({{ $url }})
</x-slot:subcopy>
</x-mail::message>
