@extends('layouts.app')
@section('content')
<div x-data="graphControls()">
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Link Graph</h1>
        </div>
        <div class="flex items-center gap-3">
            {{-- Legend --}}
            <div class="flex items-center gap-3 text-xs">
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-purple-500 inline-block"></span> Homepage</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-blue-500 inline-block"></span> Pillar</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-teal-500 inline-block"></span> Cluster</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span> Orphan</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Sink</span>
            </div>
            <button @click="resetZoom()" class="btn btn-secondary btn-xs">Reset Zoom</button>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-3 mb-4 flex items-center gap-4">
        <span class="text-xs font-medium text-gray-500">Show:</span>
        <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="showHomepage" @change="updateGraph()" checked class="rounded"> Homepage</label>
        <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="showPillar" @change="updateGraph()" checked class="rounded"> Pillar</label>
        <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="showCluster" @change="updateGraph()" checked class="rounded"> Cluster</label>
        <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="showOrphan" @change="updateGraph()" checked class="rounded"> Orphan</label>
        <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="showSink" @change="updateGraph()" checked class="rounded"> Sink</label>
    </div>

    {{-- Graph container --}}
    <div class="card overflow-hidden" style="height: 600px;">
        <div id="graph-container" style="width: 100%; height: 100%;"></div>
    </div>

    {{-- Tooltip --}}
    <div id="graph-tooltip" class="fixed hidden bg-gray-900 text-white text-xs rounded-lg px-3 py-2 pointer-events-none z-50 shadow-lg" style="max-width: 300px;">
        <p class="font-medium" id="tooltip-title"></p>
        <p class="text-gray-300 mt-0.5" id="tooltip-url"></p>
        <div class="flex gap-3 mt-1 text-gray-400">
            <span>In: <span id="tooltip-inbound" class="text-white"></span></span>
            <span>Out: <span id="tooltip-outbound" class="text-white"></span></span>
            <span>Auth: <span id="tooltip-authority" class="text-white"></span></span>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.8.5/d3.min.js"></script>
<script>
let graphCtrl = null;
function graphControls() {
    return {
        showHomepage: true, showPillar: true, showCluster: true, showOrphan: true, showSink: true,
        svg: null, zoom: null,
        init() { graphCtrl = this; },
        resetZoom() {
            if (this.svg && this.zoom) {
                this.svg.transition().duration(500).call(this.zoom.transform, d3.zoomIdentity);
            }
        },
        updateGraph() {
            loadGraph(this);
        }
    };
}

let graphData = null;

async function loadGraph(controls) {
    if (!graphData) {
        const res = await fetch('{{ route("internal-links.graphData", $project) }}');
        graphData = await res.json();
    }

    const container = document.getElementById('graph-container');
    container.innerHTML = '';

    const width = container.clientWidth;
    const height = container.clientHeight;

    const colorMap = {
        homepage: '#a855f7', pillar: '#3b82f6', cluster: '#14b8a6',
        orphan: '#ef4444', sink: '#f59e0b'
    };

    const sizeMap = {
        homepage: 16, pillar: 10, cluster: 6, orphan: 6, sink: 6
    };

    // Filter nodes
    const visibleTypes = [];
    if (controls.showHomepage) visibleTypes.push('homepage');
    if (controls.showPillar) visibleTypes.push('pillar');
    if (controls.showCluster) visibleTypes.push('cluster');
    if (controls.showOrphan) visibleTypes.push('orphan');
    if (controls.showSink) visibleTypes.push('sink');

    const nodes = graphData.nodes.filter(n => visibleTypes.includes(n.type));
    const nodeIds = new Set(nodes.map(n => n.id));
    const edges = graphData.edges.filter(e => nodeIds.has(e.source) && nodeIds.has(e.target));

    const svg = d3.select(container).append('svg')
        .attr('width', width).attr('height', height);

    const zoom = d3.zoom().scaleExtent([0.1, 4]).on('zoom', (e) => {
        g.attr('transform', e.transform);
    });

    svg.call(zoom);
    controls.svg = svg;
    controls.zoom = zoom;

    const g = svg.append('g');

    // Arrowhead marker
    svg.append('defs').append('marker')
        .attr('id', 'arrowhead').attr('viewBox', '0 -5 10 10')
        .attr('refX', 20).attr('refY', 0)
        .attr('markerWidth', 6).attr('markerHeight', 6)
        .attr('orient', 'auto')
        .append('path').attr('d', 'M0,-5L10,0L0,5').attr('fill', '#cbd5e1');

    const simulation = d3.forceSimulation(nodes)
        .force('link', d3.forceLink(edges).id(d => d.id).distance(80))
        .force('charge', d3.forceManyBody().strength(-150))
        .force('center', d3.forceCenter(width / 2, height / 2))
        .force('collide', d3.forceCollide().radius(d => sizeMap[d.type] + 5));

    const link = g.append('g').selectAll('line')
        .data(edges).join('line')
        .attr('stroke', '#e2e8f0').attr('stroke-width', d => Math.min(3, d.weight))
        .attr('marker-end', 'url(#arrowhead)').attr('stroke-opacity', 0.5);

    const node = g.append('g').selectAll('circle')
        .data(nodes).join('circle')
        .attr('r', d => sizeMap[d.type] || 6)
        .attr('fill', d => colorMap[d.type] || '#94a3b8')
        .attr('stroke', '#fff').attr('stroke-width', 1.5)
        .style('cursor', 'pointer')
        .call(d3.drag()
            .on('start', (e, d) => { if (!e.active) simulation.alphaTarget(0.3).restart(); d.fx = d.x; d.fy = d.y; })
            .on('drag', (e, d) => { d.fx = e.x; d.fy = e.y; })
            .on('end', (e, d) => { if (!e.active) simulation.alphaTarget(0); d.fx = null; d.fy = null; })
        );

    const tooltip = document.getElementById('graph-tooltip');
    node.on('mouseover', (e, d) => {
        document.getElementById('tooltip-title').textContent = d.label;
        document.getElementById('tooltip-url').textContent = d.id;
        document.getElementById('tooltip-inbound').textContent = d.inbound;
        document.getElementById('tooltip-outbound').textContent = d.outbound;
        document.getElementById('tooltip-authority').textContent = d.authority;
        tooltip.classList.remove('hidden');
        tooltip.style.left = (e.pageX + 15) + 'px';
        tooltip.style.top = (e.pageY - 10) + 'px';
    }).on('mousemove', (e) => {
        tooltip.style.left = (e.pageX + 15) + 'px';
        tooltip.style.top = (e.pageY - 10) + 'px';
    }).on('mouseout', () => {
        tooltip.classList.add('hidden');
    }).on('click', (e, d) => {
        // Highlight connected nodes
        const connectedIds = new Set();
        connectedIds.add(d.id);
        edges.forEach(edge => {
            const src = typeof edge.source === 'object' ? edge.source.id : edge.source;
            const tgt = typeof edge.target === 'object' ? edge.target.id : edge.target;
            if (src === d.id) connectedIds.add(tgt);
            if (tgt === d.id) connectedIds.add(src);
        });
        node.attr('opacity', n => connectedIds.has(n.id) ? 1 : 0.15);
        link.attr('opacity', l => {
            const src = typeof l.source === 'object' ? l.source.id : l.source;
            const tgt = typeof l.target === 'object' ? l.target.id : l.target;
            return (src === d.id || tgt === d.id) ? 1 : 0.05;
        });
    });

    // Double click to reset highlight
    svg.on('dblclick', () => {
        node.attr('opacity', 1);
        link.attr('opacity', 0.5);
    });

    simulation.on('tick', () => {
        link.attr('x1', d => d.source.x).attr('y1', d => d.source.y)
            .attr('x2', d => d.target.x).attr('y2', d => d.target.y);
        node.attr('cx', d => d.x).attr('cy', d => d.y);
    });

    // Stop after 300 iterations
    setTimeout(() => simulation.stop(), 5000);
}

// Wait for Alpine to initialize, then load graph
setTimeout(() => {
    if (graphCtrl) {
        loadGraph(graphCtrl);
    } else {
        const fallback = {
            showHomepage: true, showPillar: true, showCluster: true,
            showOrphan: true, showSink: true, svg: null, zoom: null,
        };
        loadGraph(fallback);
    }
}, 500);
</script>
@endpush
@endsection
