@include('errors.layout', ['code' => 503, 'title' => __('Updating the system'), 'text' => __('We are installing an update. It takes about a minute. Your data is safe.'), 'reload' => true])
