@if ($paginator->hasPages())
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color:#F7E4EA!important;">
        <small class="text-muted">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </small>
        <div class="ujmk-pagination">
            {{ $paginator->links() }}
        </div>
    </div>
@endif
