@extends('admin.layout', ['title' => 'Content management'])
@section('content')
    <div class="prose"><p>Manage the catalog, journal and homepage using the navigation above. Changes are saved to the database; preview mode continues to show only the supplied preview catalog.</p><h2>Publishing checklist</h2><ul><li>Confirm names, descriptions and images before publishing products and their categories.</li><li>Set active variant prices in minor units and maintain stock in Variant inventory. A missing stock record means zero units.</li><li>Journal posts require both Published and a publish date. Future dates schedule publication.</li><li>Only administrators can manage business settings, contact submissions and newsletter subscriptions.</li></ul></div>
@endsection
