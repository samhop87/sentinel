@extends('layouts.app')

@section('title', 'Issues')

@section('content')
    <livewire:issue-feed
        :selected-project-id="$selectedProjectId"
        :selected-range="$selectedRange"
        :selected-status="$selectedStatus"
    />
@endsection
