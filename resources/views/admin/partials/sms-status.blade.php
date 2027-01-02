<span class="badge {{ $m->status }}">{{ ['queued' => 'في الانتظار', 'sent' => 'أُرسلت', 'failed' => 'فشلت'][$m->status] ?? $m->status }}</span>
