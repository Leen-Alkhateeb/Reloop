<h2>{{ __('emails.new_inspection_title') }}</h2>
<p>{{ __('emails.submission') }}: {{ $submission->title }}</p>
<p>{{ __('emails.user') }}: {{ $submission->user->name }} ({{ $submission->user->email }})</p>
<p><a href="{{ route('admin.inspections.show', $submission) }}">{{ __('emails.open_admin_review') }}</a></p>
