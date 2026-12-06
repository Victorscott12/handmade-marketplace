{{--
    Shared flash messages. In a controller:
      return back()->with('success', '...');   // green
      return back()->with('error', '...');     // red
      return back()->with('warning', '...');   // yellow
--}}
@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
    @if (session($key))
        <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
