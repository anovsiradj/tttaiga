<?php
require __DIR__ . '/app/init.php';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<head>
	<?php include __DIR__ . '/app/layouts/main_head.php'; ?>
</head>

<body class="item-page">
	<?php include __DIR__ . '/app/layouts/main_navbar.php' ?>

	<?php
	$backUrl = 'epiks.php';
	$backLabel = 'Back to Epiks';
	$headerId = 'epicHeaderContent';
	$loadingLabel = 'Loading epik...';
	include __DIR__ . '/app/partials/item_header.php';
	?>

	<div class="container">
		<div class="row">
			<div class="col-md-8">
				<div class="card mb-4">
					<div class="card-header">
						<h5 class="mb-0">Epik Details</h5>
					</div>
					<div class="card-body" id="epicDetailsContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading details...</span>
							</div>
						</div>
					</div>
				</div>

				<div class="card mb-4">
					<div class="card-header">
						<h5 class="mb-0">Description</h5>
					</div>
					<div class="card-body" id="epicDescriptionContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading description...</span>
							</div>
						</div>
					</div>
				</div>

				<div class="card mb-4">
					<div class="card-header">
						<h5 class="mb-0">Komentar</h5>
					</div>
					<div class="card-body" id="epicCommentsContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading comments...</span>
							</div>
						</div>
					</div>
				</div>

				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">Usor</h5>
					</div>
					<div class="card-body" id="epicStoriesContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading usor...</span>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="col-md-4">
				<div class="card mb-4">
					<div class="card-header">
						<h5 class="mb-0">Epik Stats</h5>
					</div>
					<div class="card-body" id="epicStatsContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading stats...</span>
							</div>
						</div>
					</div>
				</div>

				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">Metadata</h5>
					</div>
					<div class="card-body" id="epicMetadataContent">
						<div class="loading-spinner">
							<div class="spinner-border" role="status">
								<span class="visually-hidden">Loading metadata...</span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- jQuery and Bootstrap JS -->
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

	<!-- Theme Script -->
	<script src="assets/taiga.js"></script>

	<script src="assets/auth-redirect.js"></script>

	<script>
		$(document).ready(function () {
			const session = window.TTTaigaSession || {};
			const token = session.authenticated ? 'session' : null;

			if (!token) {
				tttaigaAuthRedirect();
				return;
			}

			const config = <?php echo json_encode(include 'app/configs/taiga.php'); ?>;
			const apiUrl = session.apiUrl || config.servers.default.api_url;

			// Get epic ID from URL
			const urlParams = new URLSearchParams(window.location.search);
			const epicId = urlParams.get('id');

			if (!epicId) {
				window.location.href = 'epiks.php';
				return;
			}

			taigaLoadComments('#epicCommentsContent', 'epic', epicId, apiUrl, token);

			// Load epic data
			loadEpicData(epicId);


			function loadEpicData(epicId) {
				// Load epic basic info
				$.ajax({
					url: 'api.php/epics/' + epicId,
					type: 'GET',
					headers: {
						'Authorization': 'Bearer ' + token,
						'Content-Type': 'application/json',
						'X-Taiga-Api-Url': apiUrl
					},
					success: function (epic) {
						displayEpicHeader(epic);
						displayEpicDetails(epic);
						displayEpicDescription(epic);
						displayEpicMetadata(epic);

						// Load additional data
						loadEpicStats(epicId);
						loadEpicUserStories(epicId);
					},
					error: function (xhr) {
						console.error('Failed to load epik:', xhr);
						$('#epicHeaderContent').html(`
					<div class="alert alert-danger">
						Failed to load epik. Please check if you have access to this epik.
						<a href="epiks.php" class="btn btn-sm btn-outline-danger ms-2">Back to Epiks</a>
					</div>
				`);
					}
				});
			}

			function loadEpicStats(epicId) {
				// Load epic statistics
				const statsHtml = `
			<div class="row text-center">
				<div class="col-6">
					<div class="stats-card">
						<div class="stat-number">0</div>
						<small class="text-muted">Usor</small>
					</div>
				</div>
				<div class="col-6">
					<div class="stats-card">
						<div class="stat-number">0</div>
						<small class="text-muted">Points</small>
					</div>
				</div>
			</div>
		`;
				$('#epicStatsContent').html(statsHtml);
			}

			function loadEpicUserStories(epicId) {
				// Load user stories for this epic
				$.ajax({
					url: 'api.php/userstories?epic=' + epicId,
					type: 'GET',
					headers: {
						'Authorization': 'Bearer ' + token,
						'Content-Type': 'application/json',
						'X-Taiga-Api-Url': apiUrl
					},
					success: function (stories) {
						displayEpicUserStories(stories);
					},
					error: function (xhr) {
						console.error('Failed to load usors:', xhr);
						$('#epicStoriesContent').html(`
					<div class="alert alert-warning">
						Unable to load usors for this epik.
					</div>
				`);
					}
				});
			}

			function displayEpicHeader(epic) {
				const statusInfo = taigaGetStatusInfo(epic);
				const statusBadge = taigaRenderStatusBadge(statusInfo);
				const headerHtml = `
			<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-md-between">
				<div class="me-3">
					<h1 class="display-4 mb-2">${epic.subject || 'Untitled Epik'}</h1>
					<p class="lead mb-0">Ref: #${epic.ref}</p>
					<div class="mt-2 text-white">
						${statusBadge}
					</div>
				</div>
				<div class="mt-3 mt-md-0">
					<a class="btn btn-light btn-sm d-none" id="epicTaigaLinkBtn" href="#" target="_blank" rel="noopener">Open in Taiga</a>
				</div>
			</div>
		`;
				$('#epicHeaderContent').html(headerHtml);

				const taigaLink = taigaItemPermalink('epic', epic, apiUrl);
				if (taigaLink) {
					$('#epicTaigaLinkBtn').removeClass('d-none').attr('href', taigaLink);
				} else if (epic.project) {
					taigaGetProjectSlug(epic.project, apiUrl, token).then(function (projectSlug) {
						const link = taigaItemPermalink('epic', epic, apiUrl, { projectSlug: projectSlug });
						if (link) {
							$('#epicTaigaLinkBtn').removeClass('d-none').attr('href', link);
						}
					});
				}
			}

			function displayEpicDetails(epic) {
				const detailsHtml = `
			<div class="row">
				<div class="col-6">
					<strong>Project:</strong><br>
					<span id="projectName">Loading...</span>
				</div>
				<div class="col-6">
					<strong>Color:</strong><br>
					<span style="color: ${epic.color || '#666666'};">${epic.color || 'Default'}</span>
				</div>
				<div class="col-6 mt-3">
					<strong>Created:</strong><br>
					${new Date(epic.created_date).toLocaleDateString()}
				</div>
				<div class="col-6 mt-3">
					<strong>Modified:</strong><br>
					${new Date(epic.modified_date).toLocaleDateString()}
				</div>
			</div>
		`;
				$('#epicDetailsContent').html(detailsHtml);

				// Load project name
				if (epic.project) {
					$.ajax({
						url: 'api.php/projects/' + epic.project,
						type: 'GET',
						headers: {
							'Authorization': 'Bearer ' + token,
							'Content-Type': 'application/json',
							'X-Taiga-Api-Url': apiUrl
						},
						success: function (project) {
							$('#projectName').text(project.name);
						},
						error: function () {
							$('#projectName').text('Unknown Project');
						}
					});
				}
			}

			function displayEpicDescription(epic) {
				const html = taigaRenderContent(epic.description);
				$('#epicDescriptionContent').html(html);
			}

			function displayEpicMetadata(epic) {
				const metadataHtml = `
			<div class="small">
				<div class="mb-2">
					<strong>Epik ID:</strong><br>
					<code>${epic.id}</code>
				</div>
				<div class="mb-2">
					<strong>Version:</strong><br>
					${epic.version || 'N/A'}
				</div>
				<div class="mb-2">
					<strong>Project ID:</strong><br>
					<code>${epic.project || 'N/A'}</code>
				</div>
				<div class="mb-2">
					<strong>Owner:</strong><br>
					${epic.owner || 'N/A'}
				</div>
				<div>
					<strong>Assigned To:</strong><br>
					${epic.assigned_to || 'Unassigned'}
				</div>
			</div>
		`;
				$('#epicMetadataContent').html(metadataHtml);
			}

			function displayEpicUserStories(stories) {
				if (stories.length === 0) {
					$('#epicStoriesContent').html(`
						<div class="text-muted italic">
							<em>(kosong)</em>
						</div>
					`);
					return;
				}

				let html = '';
				stories.forEach(story => {
					const statusInfo = taigaGetStatusInfo(story);
					const statusBadge = taigaRenderStatusBadge(statusInfo);
					const assignedTo = story.assigned_to_extra_info ? story.assigned_to_extra_info.full_name_display : (story.assigned_to ? 'User ID: ' + story.assigned_to : 'Unassigned');
					html += `
				<div class="card user-story-card mb-2">
					<div class="card-body py-2">
						<div class="d-flex justify-content-between align-items-start">
							<h6 class="card-title mb-1">${story.subject || 'Untitled Usor'}</h6>
							${statusBadge}
						</div>
						<div class="d-flex justify-content-between align-items-center">
							<small class="text-muted">Ref: #${story.ref}</small>
							<small class="text-muted text-truncate ms-2">Assigned: <strong>${assignedTo}</strong></small>
						</div>
						${story.description ? `
							<p class="card-text small text-muted mb-0 mt-1">
								${story.description.substring(0, 100) + (story.description.length > 100 ? '...' : '')}
							</p>
						` : ''}
					</div>
				</div>
			`;
				});

				$('#epicStoriesContent').html(html);
			}


		});
	</script>

</body>

</html>
