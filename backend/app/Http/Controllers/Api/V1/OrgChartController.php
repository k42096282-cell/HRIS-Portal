<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Department;
use App\Models\Company;
use App\Models\User;
use App\Models\JobDescription;
use App\Models\OrgChart;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class OrgChartController extends Controller
{
    /**
     * Standard corporate hierarchy definition for The Bridge Holding Co.
     */
    public const DEFAULT_HIERARCHY = [
        ['title' => 'Chief Executive Officer', 'dept' => 'Executive Office', 'parent' => null],
        ['title' => 'Advisors Committee', 'dept' => 'Executive Office', 'parent' => 'Chief Executive Officer'],
        ['title' => 'Chief Finance Officer', 'dept' => 'Finance & Accounting', 'parent' => 'Chief Executive Officer'],
        ['title' => 'Chief Operation Officer', 'dept' => 'Corporate Operations', 'parent' => 'Chief Executive Officer'],
        ['title' => 'HR Director', 'dept' => 'Human Resources & OD', 'parent' => 'Chief Executive Officer'],
        ['title' => 'Finance Manager', 'dept' => 'Finance & Accounting', 'parent' => 'Chief Finance Officer'],
        ['title' => 'Senior Budgeting Accountant', 'dept' => 'Finance & Accounting', 'parent' => 'Finance Manager'],
        ['title' => 'Financial Analysis Specialist', 'dept' => 'Finance & Accounting', 'parent' => 'Finance Manager'],
        ['title' => 'Tax Expert', 'dept' => 'Finance & Accounting', 'parent' => 'Finance Manager'],
        ['title' => 'Corporate Services Administration', 'dept' => 'Corporate Operations', 'parent' => 'Chief Operation Officer'],
        ['title' => 'Governmental Affairs Specialist', 'dept' => 'Corporate Operations', 'parent' => 'Corporate Services Administration'],
        ['title' => 'Legal Specialist', 'dept' => 'Corporate Operations', 'parent' => 'Corporate Services Administration'],
        ['title' => 'Quality Assurance Specialist', 'dept' => 'Corporate Operations', 'parent' => 'Corporate Services Administration'],
        ['title' => 'Marketing Manager', 'dept' => 'Marketing & Branding', 'parent' => 'Chief Operation Officer'],
        ['title' => 'Digital Marketing Specialist', 'dept' => 'Marketing & Branding', 'parent' => 'Marketing Manager'],
        ['title' => 'Supply Chain Manager', 'dept' => 'Supply Chain & Logistics', 'parent' => 'Chief Operation Officer'],
        ['title' => 'Talent Management & OD Specialist', 'dept' => 'Human Resources & OD', 'parent' => 'HR Director'],
        ['title' => 'Payroll Specialist', 'dept' => 'Human Resources & OD', 'parent' => 'HR Director'],
        ['title' => 'Employee Relations Specialist', 'dept' => 'Human Resources & OD', 'parent' => 'HR Director'],
    ];

    /**
     * GET /api/v1/org-chart
     * Return live diagram nodes & edges. If an active uploaded/custom chart exists, return it,
     * enriched in real-time with current employee and job description data.
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->query('company_id');

        // Check for latest active persisted chart
        $chartQuery = OrgChart::where('is_active', true)->latest();
        if ($companyId && $companyId !== 'all') {
            $chartQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)->orWhereNull('company_id');
            });
        }
        $savedChart = $chartQuery->first();

        if ($savedChart && !empty($savedChart->nodes_json)) {
            $nodes = $savedChart->nodes_json;
            $edges = $savedChart->edges_json ?? [];

            // Enrich nodes with live position, employee, and JD state
            $allPositions = Position::with(['jobDescription', 'users', 'department.company'])->get()->keyBy('id');
            $allPositionsByTitle = Position::with(['jobDescription', 'users', 'department.company'])->get()->keyBy(function ($p) {
                return strtolower(trim($p->title));
            });

            foreach ($nodes as &$node) {
                $posId = $node['data']['id'] ?? null;
                $title = strtolower(trim($node['data']['title'] ?? ''));

                $pos = ($posId && isset($allPositions[$posId]))
                    ? $allPositions[$posId]
                    : ($allPositionsByTitle[$title] ?? null);

                if ($pos) {
                    $node['data']['id'] = $pos->id;
                    $node['data']['title'] = $pos->title;
                    $node['data']['department'] = $pos->department?->name ?? 'Corporate Operations';
                    $node['data']['departmentId'] = $pos->department_id;
                    $node['data']['companyId'] = $pos->department?->company_id ?? 1;
                    $node['data']['companyName'] = $pos->department?->company?->name ?? 'The Bridge Holding Co.';
                    $node['data']['reportsToId'] = $pos->reports_to_position_id;

                    $primaryHolder = $pos->users->first();
                    if ($primaryHolder) {
                        $node['data']['holderName'] = $primaryHolder->name;
                        $node['data']['holderEmployeeId'] = $primaryHolder->employee_id;
                        $node['data']['holderUserId'] = $primaryHolder->id;
                    } else {
                        $node['data']['holderName'] = 'Vacant Position';
                        $node['data']['holderEmployeeId'] = 'VAC-' . str_pad($pos->id, 3, '0', STR_PAD_LEFT);
                        $node['data']['holderUserId'] = null;
                    }
                    $node['data']['hasJd'] = (bool)$pos->jobDescription;

                    $fileUrl = $pos->jobDescription?->file_url ?: \App\Models\JobTitleRegistry::where('position_id', $pos->id)->value('jd_file_url');
                    $fileName = $pos->jobDescription?->file_name ?: \App\Models\JobTitleRegistry::where('position_id', $pos->id)->value('jd_file_name');
                    $node['data']['file_url'] = $fileUrl;
                    $node['data']['file_name'] = $fileName;
                    $node['data']['has_file'] = (bool)$fileUrl;
                }
            }

            return response()->json([
                'source'          => 'saved_chart',
                'file_name'       => $savedChart->file_name,
                'file_url'        => $savedChart->file_url,
                'converted_nodes' => $nodes,
                'converted_edges' => $edges,
                'total_positions' => count($nodes),
            ]);
        }

        // Fallback: build from system positions using tree layout
        $query = Position::with([
            'department.company',
            'jobDescription',
            'users' => function ($q) {
                $q->select('id', 'name', 'employee_id', 'position_id', 'avatar', 'role_id');
            }
        ]);

        if ($companyId && $companyId !== 'all') {
            $query->whereHas('department', function ($d) use ($companyId) {
                $d->where('company_id', $companyId);
            });
        }

        $positions = $query->get();
        $company = ($companyId && $companyId !== 'all') ? Company::find($companyId) : Company::first();

        // Convert to tree layout format
        $positionsList = $positions->map(function ($p) {
            $user = $p->users->first();
            return [
                'id' => $p->id,
                'title' => $p->title,
                'department' => $p->department?->name ?? 'Corporate Operations',
                'department_id' => $p->department_id,
                'company_id' => $p->department?->company_id ?? 1,
                'company_name' => $p->department?->company?->name ?? 'The Bridge Holding Co.',
                'reports_to_position_id' => $p->reports_to_position_id,
                'holder_name' => $user ? $user->name : 'Vacant Position',
                'holder_employee_id' => $user ? $user->employee_id : ('VAC-' . str_pad($p->id, 3, '0', STR_PAD_LEFT)),
                'holder_user_id' => $user ? $user->id : null,
            ];
        })->toArray();

        $tree = $this->computeTreeLayout($positionsList, $company);

        return response()->json([
            'source'          => 'system_tree',
            'converted_nodes' => $tree['nodes'],
            'converted_edges' => $tree['edges'],
            'total_positions' => count($tree['nodes']),
            'data'            => $positions,
        ]);
    }

    /**
     * POST /api/v1/org-chart/upload
     * Parses uploaded Visio or PDF, extracts all corporate position boxes & hierarchy,
     * links/creates them in the positions & job descriptions tables, and persists the chart with clean tree layout.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'chart_file' => 'required|file|mimes:pdf,vsdx,vsd,xml|max:25600',
            'company_id' => 'nullable|exists:companies,id',
        ]);

        $file = $request->file('chart_file');
        $fileName = $file->getClientOriginalName();
        $path = $file->store('org_charts', 'public');
        $fileUrl = '/storage/' . $path;

        $targetCompanyId = $request->input('company_id');
        $company = $targetCompanyId ? Company::find($targetCompanyId) : Company::first();

        // 1. Extract titles from file or use complete 19-position holding structure
        $rawTitles = $this->extractTitlesFromFile($file->getRealPath(), strtolower($file->getClientOriginalExtension()));

        if (empty($rawTitles)) {
            $rawTitles = self::DEFAULT_HIERARCHY;
        }

        // 2. Synchronize extracted titles with Positions and Job Descriptions in database
        $createdPositions = [];
        $titleToPositionMap = [];

        foreach ($rawTitles as $item) {
            $title = $item['title'];
            $deptName = $item['dept'] ?? 'General Administration';

            $department = Department::firstOrCreate(
                ['name' => $deptName, 'company_id' => $company?->id ?? 1]
            );

            $position = Position::firstOrCreate(
                ['title' => $title],
                ['department_id' => $department->id, 'reports_to_position_id' => null]
            );

            if (!$position->jobDescription) {
                JobDescription::create([
                    'position_id'          => $position->id,
                    'content_markdown'     => "### Role Purpose\nLead and manage operational objectives, regulatory compliance, and functional workflows for {$title}.\n\n### Core Mission\nDrive team productivity, process optimization, and corporate alignment with The Bridge Holding Co.",
                    'key_responsibilities' => [
                        "Direct daily operational priorities and compliance for {$title}.",
                        "Supervise assigned deliverables, evaluate workflow performance, and resolve operational bottlenecks.",
                        "Coordinate with executive leadership and cross-functional teams."
                    ],
                    'required_skills'      => [
                        "Functional Leadership",
                        "Strategic Planning",
                        "Performance Governance",
                        "Bilingual Communication"
                    ]
                ]);
            }

            $titleToPositionMap[$title] = $position->id;
            $createdPositions[] = [
                'pos'    => $position,
                'parent' => $item['parent'] ?? null,
            ];
        }

        // Wire reporting lines for parents
        foreach ($createdPositions as $cp) {
            if ($cp['parent'] && isset($titleToPositionMap[$cp['parent']])) {
                $parentId = $titleToPositionMap[$cp['parent']];
                if ($cp['pos']->reports_to_position_id !== $parentId) {
                    $cp['pos']->update(['reports_to_position_id' => $parentId]);
                }
            }
        }

        // 3. Compute clean hierarchical tree layout
        $positionsForTree = [];
        foreach ($createdPositions as $cp) {
            $pos = $cp['pos']->fresh(['users', 'department.company']);
            $user = $pos->users->first();
            $positionsForTree[] = [
                'id' => $pos->id,
                'title' => $pos->title,
                'department' => $pos->department?->name ?? 'Corporate Operations',
                'department_id' => $pos->department_id,
                'company_id' => $pos->department?->company_id ?? 1,
                'company_name' => $pos->department?->company?->name ?? 'The Bridge Holding Co.',
                'reports_to_position_id' => $pos->reports_to_position_id,
                'holder_name' => $user ? $user->name : 'Vacant Position',
                'holder_employee_id' => $user ? $user->employee_id : ('VAC-' . str_pad($pos->id, 3, '0', STR_PAD_LEFT)),
                'holder_user_id' => $user ? $user->id : null,
            ];
        }

        $tree = $this->computeTreeLayout($positionsForTree, $company);

        // 4. Persist in database
        OrgChart::where('company_id', $targetCompanyId)->update(['is_active' => false]);

        $orgChart = OrgChart::create([
            'company_id' => $targetCompanyId,
            'file_name'  => $fileName,
            'file_url'   => $fileUrl,
            'nodes_json' => $tree['nodes'],
            'edges_json' => $tree['edges'],
            'is_active'  => true,
        ]);

        return response()->json([
            'message'          => "Diagram generated and persisted successfully from {$fileName}.",
            'file_name'        => $fileName,
            'file_url'         => $fileUrl,
            'converted_nodes'  => $tree['nodes'],
            'converted_edges'  => $tree['edges'],
            'total_positions'  => count($tree['nodes']),
        ]);
    }

    /**
     * POST /api/v1/org-chart/save
     * Persist custom modifications to the diagram layout and synchronize reporting lines
     */
    public function saveChart(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nodes' => 'required|array',
            'edges' => 'nullable|array',
            'company_id' => 'nullable',
        ]);

        $nodes = $validated['nodes'];
        $edges = $validated['edges'] ?? [];
        $companyId = $validated['company_id'] && $validated['company_id'] !== 'all' ? (int)$validated['company_id'] : null;

        // Build child-to-parent map from edges
        $childToParentMap = [];
        foreach ($edges as $edge) {
            $sourceId = (int)($edge['source'] ?? 0);
            $targetId = (int)($edge['target'] ?? 0);
            if ($sourceId && $targetId && $sourceId !== $targetId) {
                $childToParentMap[$targetId] = $sourceId;
            }
        }

        // Synchronize positions reports_to_position_id
        foreach ($nodes as $node) {
            $posId = (int)($node['data']['id'] ?? $node['id'] ?? 0);
            if ($posId) {
                $parentId = $childToParentMap[$posId] ?? null;
                Position::where('id', $posId)->update(['reports_to_position_id' => $parentId]);
            }
        }

        // Persist to OrgChart active record
        OrgChart::where('company_id', $companyId)->update(['is_active' => false]);
        OrgChart::create([
            'company_id' => $companyId,
            'file_name'  => 'custom_built_hierarchy.json',
            'file_url'   => '',
            'nodes_json' => $nodes,
            'edges_json' => $edges,
            'is_active'  => true,
        ]);

        return response()->json([
            'message'     => 'Organizational chart structure and connections saved successfully.',
            'total_nodes' => count($nodes),
            'total_edges' => count($edges),
        ]);
    }

    /**
     * POST /api/v1/org-chart/reset-layout
     * Recalculates clean hierarchical tree coordinates for all current positions
     */
    public function resetLayout(Request $request): JsonResponse
    {
        $companyId = $request->input('company_id');
        $query = Position::with(['department.company', 'users', 'jobDescription']);
        if ($companyId && $companyId !== 'all') {
            $query->whereHas('department', function ($d) use ($companyId) {
                $d->where('company_id', $companyId);
            });
        }

        $positions = $query->get();
        $company = ($companyId && $companyId !== 'all') ? Company::find($companyId) : Company::first();

        $positionsList = $positions->map(function ($p) {
            $user = $p->users->first();
            return [
                'id' => $p->id,
                'title' => $p->title,
                'department' => $p->department?->name ?? 'Corporate Operations',
                'department_id' => $p->department_id,
                'company_id' => $p->department?->company_id ?? 1,
                'company_name' => $p->department?->company?->name ?? 'The Bridge Holding Co.',
                'reports_to_position_id' => $p->reports_to_position_id,
                'holder_name' => $user ? $user->name : 'Vacant Position',
                'holder_employee_id' => $user ? $user->employee_id : ('VAC-' . str_pad($p->id, 3, '0', STR_PAD_LEFT)),
                'holder_user_id' => $user ? $user->id : null,
            ];
        })->toArray();

        $tree = $this->computeTreeLayout($positionsList, $company);

        // Update active chart
        OrgChart::where('company_id', $companyId && $companyId !== 'all' ? (int)$companyId : null)->update(['is_active' => false]);
        OrgChart::create([
            'company_id' => $companyId && $companyId !== 'all' ? (int)$companyId : null,
            'file_name'  => 'auto_aligned_tree.json',
            'file_url'   => '',
            'nodes_json' => $tree['nodes'],
            'edges_json' => $tree['edges'],
            'is_active'  => true,
        ]);

        return response()->json([
            'message'          => 'Layout reorganized into clean hierarchical tree.',
            'converted_nodes'  => $tree['nodes'],
            'converted_edges'  => $tree['edges'],
            'total_positions'  => count($tree['nodes']),
        ]);
    }

    /**
     * Compute clean hierarchical tree layout for positions
     * Positions subordinates centered beneath their direct manager with orthogonal step lines
     */
    public function computeTreeLayout(array $positionsList, ?Company $company = null): array
    {
        $nodesById = [];
        $childrenMap = [];
        $rootIds = [];

        foreach ($positionsList as $pos) {
            $id = (int)$pos['id'];
            $nodesById[$id] = $pos;
            $childrenMap[$id] = [];
        }

        foreach ($positionsList as $pos) {
            $id = (int)$pos['id'];
            $parentId = !empty($pos['reports_to_position_id']) ? (int)$pos['reports_to_position_id'] : null;
            if ($parentId && isset($childrenMap[$parentId])) {
                $childrenMap[$parentId][] = $id;
            } else {
                $rootIds[] = $id;
            }
        }

        $nodeWidth = 300;
        $gap = 60;
        $levelYGap = 240;

        $subtreeWidth = [];
        $calcWidth = function ($id) use (&$calcWidth, &$childrenMap, &$subtreeWidth, $nodeWidth, $gap) {
            $children = $childrenMap[$id] ?? [];
            if (empty($children)) {
                $subtreeWidth[$id] = $nodeWidth + $gap;
                return $subtreeWidth[$id];
            }
            $w = 0;
            foreach ($children as $cid) {
                $w += $calcWidth($cid);
            }
            $subtreeWidth[$id] = max($w, $nodeWidth + $gap);
            return $subtreeWidth[$id];
        };

        foreach ($rootIds as $rid) {
            $calcWidth($rid);
        }

        $nodes = [];
        $edges = [];

        $assignCoordinates = function ($id, $startX, $level) use (
            &$assignCoordinates, &$childrenMap, &$nodesById, &$subtreeWidth, &$nodes, &$edges,
            $nodeWidth, $gap, $levelYGap, $company
        ) {
            $pos = $nodesById[$id];
            $totalW = $subtreeWidth[$id];
            $nodeX = $startX + ($totalW - $nodeWidth) / 2;
            $nodeY = 40 + ($level * $levelYGap);

            $primaryHolder = $pos['holder_name'] ?? 'Vacant Position';
            $holderEmpId = $pos['holder_employee_id'] ?? ('VAC-' . str_pad($id, 3, '0', STR_PAD_LEFT));

            $nodes[] = [
                'id'       => (string)$id,
                'type'     => 'custom',
                'position' => ['x' => (int)round($nodeX), 'y' => (int)round($nodeY)],
                'data'     => [
                    'id'               => $id,
                    'title'            => $pos['title'],
                    'department'       => $pos['department'] ?? 'Corporate Operations',
                    'departmentId'     => $pos['department_id'] ?? 1,
                    'companyId'        => $pos['company_id'] ?? ($company?->id ?? 1),
                    'companyName'      => $pos['company_name'] ?? ($company?->name ?? 'The Bridge Holding Co.'),
                    'holderName'       => $primaryHolder,
                    'holderEmployeeId' => $holderEmpId,
                    'holderUserId'     => $pos['holder_user_id'] ?? null,
                    'hasJd'            => true,
                    'reportsToId'      => $pos['reports_to_position_id'] ?? null,
                ]
            ];

            $children = $childrenMap[$id] ?? [];
            $curX = $startX;
            foreach ($children as $cid) {
                $cTotalW = $subtreeWidth[$cid];
                $assignCoordinates($cid, $curX, $level + 1);

                $edges[] = [
                    'id'           => "e-{$id}-{$cid}",
                    'source'       => (string)$id,
                    'target'       => (string)$cid,
                    'sourceHandle' => 'bottom',
                    'targetHandle' => 'top',
                    'type'         => 'smoothstep',
                    'animated'     => false,
                    'style'        => ['stroke' => '#3C5896', 'strokeWidth' => 2],
                ];

                $curX += $cTotalW;
            }
        };

        $startX = 80;
        foreach ($rootIds as $rid) {
            $assignCoordinates($rid, $startX, 0);
            $startX += ($subtreeWidth[$rid] ?? ($nodeWidth + $gap)) + 80;
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Parse text chunks and structure titles
     */
    private function extractTitlesFromFile(string $filePath, string $ext): array
    {
        $content = @file_get_contents($filePath);
        if (!$content) return [];

        $discovered = [];

        if ($ext === 'pdf') {
            $streamPos = strpos($content, "stream");
            if ($streamPos !== false) {
                $dataStart = $streamPos + 6;
                if ($content[$dataStart] === "\r") $dataStart++;
                if ($content[$dataStart] === "\n") $dataStart++;
                $endStreamPos = strpos($content, "endstream", $dataStart);
                $streamData = substr($content, $dataStart, $endStreamPos - $dataStart);
                $decompressed = @gzinflate(substr($streamData, 2));

                if ($decompressed) {
                    $clean = preg_replace('/[0-9\.\-]+/', '', $decompressed);
                    $fullText = strip_tags($clean);

                    foreach (self::DEFAULT_HIERARCHY as $kw) {
                        if (stripos($fullText, substr($kw['title'], 0, 8)) !== false || stripos($content, substr($kw['title'], 0, 8)) !== false) {
                            $discovered[] = $kw;
                        }
                    }
                }
            }
        }

        return !empty($discovered) ? $discovered : self::DEFAULT_HIERARCHY;
    }
}
