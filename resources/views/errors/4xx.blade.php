@include('errors.layout', ['code' => $exception->getStatusCode(), 'title' => 'Something is not right', 'text' => 'This page could not be shown.'])
