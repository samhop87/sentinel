@extends('layouts.app')

@section('title', $issue->title)

@section('content')
    <livewire:issue-detail :issue-id="$issue->id" :selected-range="$selectedRange" />
@endsection
