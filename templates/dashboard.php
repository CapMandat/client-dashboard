<?php
/**
 * Dashboard Template v1.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_user = wp_get_current_user();
$categories = get_categories(array('hide_empty' => false));

// Get settings
$options = get_option('cd_settings', array(
    'tab_articles' => '1',
    'tab_flyers' => '1',
    'tab_stats' => '1',
    'tab_forms' => '0'
));

$show_articles = $options['tab_articles'] === '1';
$show_flyers = $options['tab_flyers'] === '1';
$show_stats = $options['tab_stats'] === '1' && (class_exists('WP_Statistics') || function_exists('wp_statistics_pages'));
$show_forms = $options['tab_forms'] === '1' && (class_exists('FrmForm') || function_exists('frm_forms_autoloader'));

// Determine first active tab
$first_tab = 'create';
if (!$show_articles) {
    if ($show_flyers) $first_tab = 'flyers';
    elseif ($show_forms) $first_tab = 'forms';
    elseif ($show_stats) $first_tab = 'stats';
}
?>

<div class="cd-dashboard" id="clientDashboard" data-first-tab="<?php echo esc_attr($first_tab); ?>">
    <!-- Header -->
    <header class="cd-header">
        <div class="cd-header-content">
            <div class="cd-logo">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="32" height="32" rx="8" fill="#2e94f4"/>
                    <path d="M9 12L14 17L9 22" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M15 22H23" stroke="white" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span>Tableau de Bord</span>
            </div>
            <div class="cd-user-info">
                <div class="cd-user-avatar">
                    <?php echo get_avatar($current_user->ID, 40); ?>
                </div>
                <div class="cd-user-details">
                    <span class="cd-user-name"><?php echo esc_html($current_user->display_name); ?></span>
                    <span class="cd-user-role"><?php echo esc_html(ucfirst($current_user->roles[0])); ?></span>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation Tabs -->
    <nav class="cd-tabs">
        <?php if ($show_articles) : ?>
        <button class="cd-tab <?php echo $first_tab === 'create' ? 'active' : ''; ?>" data-tab="create">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Créer un Article</span>
        </button>
        <button class="cd-tab" data-tab="manage">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                <polyline points="14,2 14,8 20,8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            <span>Gérer les Articles</span>
        </button>
        <?php endif; ?>
        
        <?php if ($show_flyers) : ?>
        <button class="cd-tab <?php echo $first_tab === 'flyers' ? 'active' : ''; ?>" data-tab="flyers">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
                <path d="M12 18v-6"/>
                <path d="M9 15l3-3 3 3"/>
            </svg>
            <span>Flyers</span>
        </button>
        <?php endif; ?>
        
        <?php if ($show_forms) : ?>
        <button class="cd-tab <?php echo $first_tab === 'forms' ? 'active' : ''; ?>" data-tab="forms">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
            <span>Formulaires</span>
        </button>
        <?php endif; ?>
        
        <?php if ($show_stats) : ?>
        <button class="cd-tab <?php echo $first_tab === 'stats' ? 'active' : ''; ?>" data-tab="stats">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v18h18"/>
                <path d="M18 17V9"/>
                <path d="M13 17V5"/>
                <path d="M8 17v-3"/>
            </svg>
            <span>Statistiques</span>
        </button>
        <?php endif; ?>
    </nav>

    <!-- Main Content -->
    <main class="cd-main">
        <?php if ($show_articles) : ?>
        <!-- Create Article Tab -->
        <div class="cd-tab-content <?php echo $first_tab === 'create' ? 'active' : ''; ?>" id="tab-create">
            <div class="cd-panel">
                <div class="cd-panel-header">
                    <h2 class="cd-panel-title">
                        <span class="cd-title-icon">✏️</span>
                        Nouvel Article
                    </h2>
                    <p class="cd-panel-subtitle">Créez et publiez votre contenu en quelques clics</p>
                </div>
                
                <form id="createArticleForm" class="cd-form">
                    <input type="hidden" id="editPostId" value="">
                    
                    <div class="cd-form-grid">
                        <!-- Left Column - Main Content -->
                        <div class="cd-form-main">
                            <div class="cd-form-group">
                                <label for="articleTitle" class="cd-label">Titre de l'article</label>
                                <input type="text" id="articleTitle" class="cd-input" placeholder="Entrez un titre accrocheur..." required>
                            </div>
                            
                            <div class="cd-form-group">
                                <label for="articleContent" class="cd-label">Contenu</label>
                                <div class="cd-editor-toolbar">
                                    <button type="button" class="cd-editor-btn" data-command="bold" title="Gras">G</button>
                                    <button type="button" class="cd-editor-btn" data-command="italic" title="Italique">I</button>
                                    <button type="button" class="cd-editor-btn" data-command="underline" title="Souligné">S</button>
                                    <span class="cd-toolbar-divider"></span>
                                    <button type="button" class="cd-editor-btn" data-command="insertUnorderedList" title="Liste à puces">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4" cy="6" r="2" fill="currentColor"/><circle cx="4" cy="12" r="2" fill="currentColor"/><circle cx="4" cy="18" r="2" fill="currentColor"/></svg>
                                    </button>
                                    <button type="button" class="cd-editor-btn" data-command="insertOrderedList" title="Liste numérotée">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><text x="3" y="8" font-size="8" fill="currentColor">1</text><text x="3" y="14" font-size="8" fill="currentColor">2</text><text x="3" y="20" font-size="8" fill="currentColor">3</text></svg>
                                    </button>
                                    <span class="cd-toolbar-divider"></span>
                                    <button type="button" class="cd-editor-btn" data-command="formatBlock" data-value="h2" title="Titre H2">H2</button>
                                    <button type="button" class="cd-editor-btn" data-command="formatBlock" data-value="h3" title="Titre H3">H3</button>
                                    <button type="button" class="cd-editor-btn" data-command="formatBlock" data-value="p" title="Paragraphe">¶</button>
                                    <span class="cd-toolbar-divider"></span>
                                    <button type="button" class="cd-editor-btn" data-command="createLink" title="Lien">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                    </button>
                                    <button type="button" class="cd-editor-btn" data-command="removeFormat" title="Supprimer le formatage">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="3" x2="21" y2="21"/><path d="M11 4H4v7M20 20H7"/></svg>
                                    </button>
                                </div>
                                <div id="articleContent" class="cd-editor" contenteditable="true" data-placeholder="Rédigez votre article ici..."></div>
                            </div>
                            
                            <div class="cd-form-group">
                                <label for="articleExcerpt" class="cd-label">Description / Extrait</label>
                                <textarea id="articleExcerpt" class="cd-textarea" rows="3" placeholder="Résumé court de l'article (apparaît dans les aperçus)..."></textarea>
                                <span class="cd-hint">Cette description apparaîtra dans les résultats de recherche et les aperçus.</span>
                            </div>
                        </div>
                        
                        <!-- Right Column - Sidebar -->
                        <div class="cd-form-sidebar">
                            <!-- Thumbnail Upload -->
                            <div class="cd-sidebar-card">
                                <h3 class="cd-sidebar-title">Image à la Une</h3>
                                <div class="cd-thumbnail-upload" id="thumbnailUpload">
                                    <input type="hidden" id="thumbnailId" value="">
                                    <div class="cd-thumbnail-preview" id="thumbnailPreview">
                                        <div class="cd-thumbnail-placeholder">
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                                <polyline points="21,15 16,10 5,21"/>
                                            </svg>
                                            <span>Cliquez pour ajouter une image</span>
                                        </div>
                                    </div>
                                    <button type="button" class="cd-btn cd-btn-outline cd-btn-sm cd-thumbnail-remove" id="removeThumbnail" style="display: none;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3,6 5,6 21,6"/><path d="M19,6v14a2,2,0,0,1-2,2H7a2,2,0,0,1-2-2V6m3,0V4a2,2,0,0,1,2-2h4a2,2,0,0,1,2,2v2"/></svg>
                                        Supprimer
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Category -->
                            <div class="cd-sidebar-card">
                                <h3 class="cd-sidebar-title">Catégorie</h3>
                                <select id="articleCategory" class="cd-select">
                                    <option value="0">— Sélectionner —</option>
                                    <?php foreach ($categories as $cat) : ?>
                                        <option value="<?php echo esc_attr($cat->term_id); ?>">
                                            <?php echo esc_html($cat->name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Publish Settings -->
                            <div class="cd-sidebar-card">
                                <h3 class="cd-sidebar-title">Publication</h3>
                                <div class="cd-status-options">
                                    <label class="cd-radio-card">
                                        <input type="radio" name="articleStatus" value="draft" checked>
                                        <span class="cd-radio-content">
                                            <span class="cd-radio-icon cd-status-draft"></span>
                                            <span class="cd-radio-label">Brouillon</span>
                                        </span>
                                    </label>
                                    <label class="cd-radio-card">
                                        <input type="radio" name="articleStatus" value="pending">
                                        <span class="cd-radio-content">
                                            <span class="cd-radio-icon cd-status-pending"></span>
                                            <span class="cd-radio-label">En attente</span>
                                        </span>
                                    </label>
                                    <label class="cd-radio-card">
                                        <input type="radio" name="articleStatus" value="publish">
                                        <span class="cd-radio-content">
                                            <span class="cd-radio-icon cd-status-publish"></span>
                                            <span class="cd-radio-label">Publié</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="cd-sidebar-actions">
                                <button type="submit" class="cd-btn cd-btn-primary cd-btn-block" id="submitArticle">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13 7,21"/><polyline points="7,3 7,8 15,8"/></svg>
                                    <span id="submitBtnText">Enregistrer l'article</span>
                                </button>
                                <button type="button" class="cd-btn cd-btn-ghost cd-btn-block" id="resetForm">
                                    Réinitialiser
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Manage Articles Tab -->
        <div class="cd-tab-content" id="tab-manage">
            <div class="cd-panel">
                <div class="cd-panel-header">
                    <div class="cd-panel-header-main">
                        <h2 class="cd-panel-title">
                            <span class="cd-title-icon">📚</span>
                            Gestion des Articles
                        </h2>
                        <p class="cd-panel-subtitle">Modifiez, supprimez ou consultez vos articles</p>
                    </div>
                </div>
                
                <!-- Filters Bar -->
                <div class="cd-filters-bar">
                    <div class="cd-search-box">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="searchArticles" class="cd-search-input" placeholder="Rechercher un article...">
                    </div>
                    <div class="cd-filter-group">
                        <select id="filterStatus" class="cd-select cd-select-sm">
                            <option value="any">Tous les statuts</option>
                            <option value="publish">Publiés</option>
                            <option value="draft">Brouillons</option>
                            <option value="pending">En attente</option>
                        </select>
                        <button type="button" class="cd-btn cd-btn-outline cd-btn-sm" id="refreshArticles">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23,4 23,10 17,10"/><polyline points="1,20 1,14 7,14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            Actualiser
                        </button>
                    </div>
                </div>
                
                <!-- Articles List -->
                <div class="cd-articles-container">
                    <div class="cd-articles-list" id="articlesList">
                        <div class="cd-loading">
                            <div class="cd-spinner"></div>
                            <span>Chargement des articles...</span>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="cd-pagination" id="articlesPagination" style="display: none;">
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="prevPage" disabled>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15,18 9,12 15,6"/></svg>
                            Précédent
                        </button>
                        <span class="cd-pagination-info" id="paginationInfo">Page 1 sur 1</span>
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="nextPage" disabled>
                            Suivant
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9,18 15,12 9,6"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_flyers) : ?>
        <!-- Flyers Tab -->
        <div class="cd-tab-content <?php echo $first_tab === 'flyers' ? 'active' : ''; ?>" id="tab-flyers">
            <div class="cd-panel">
                <div class="cd-panel-header">
                    <div class="cd-panel-header-main">
                        <h2 class="cd-panel-title">
                            <span class="cd-title-icon">📄</span>
                            Gestion des Flyers
                        </h2>
                        <p class="cd-panel-subtitle">Uploadez et gérez vos flyers (PNG, JPG ou PDF)</p>
                    </div>
                </div>
                
                <!-- Upload Area -->
                <div class="cd-flyer-upload-section">
                    <div class="cd-flyer-upload-area" id="flyerUploadArea">
                        <input type="file" id="flyerFileInput" accept=".png,.jpg,.jpeg,.pdf" style="display: none;">
                        <div class="cd-upload-content">
                            <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14,2 14,8 20,8"/>
                                <path d="M12 18v-6"/>
                                <path d="M9 15l3-3 3 3"/>
                            </svg>
                            <h3>Glissez-déposez votre flyer ici</h3>
                            <p>ou cliquez pour sélectionner un fichier</p>
                            <span class="cd-upload-formats">Formats acceptés : PNG, JPG, PDF</span>
                        </div>
                    </div>
                    
                    <div class="cd-flyer-form" id="flyerForm" style="display: none;">
                        <div class="cd-flyer-preview" id="flyerPreviewContainer">
                            <img id="flyerPreviewImage" src="" alt="">
                            <div class="cd-pdf-preview" id="flyerPreviewPdf" style="display: none;">
                                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14,2 14,8 20,8"/>
                                    <text x="7" y="17" font-size="6" fill="currentColor" stroke="none" font-weight="bold">PDF</text>
                                </svg>
                                <span id="flyerFileName"></span>
                            </div>
                        </div>
                        <div class="cd-flyer-form-fields">
                            <div class="cd-form-group">
                                <label for="flyerTitle" class="cd-label">Titre du flyer</label>
                                <input type="text" id="flyerTitle" class="cd-input" placeholder="Nom du flyer...">
                            </div>
                            <div class="cd-flyer-form-actions">
                                <button type="button" class="cd-btn cd-btn-primary" id="uploadFlyerBtn">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17,8 12,3 7,8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    Uploader le flyer
                                </button>
                                <button type="button" class="cd-btn cd-btn-ghost" id="cancelFlyerUpload">
                                    Annuler
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Flyers Grid -->
                <div class="cd-flyers-container">
                    <h3 class="cd-section-title">Flyers existants</h3>
                    <div class="cd-flyers-grid" id="flyersGrid">
                        <div class="cd-loading">
                            <div class="cd-spinner"></div>
                            <span>Chargement des flyers...</span>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="cd-pagination" id="flyersPagination" style="display: none;">
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="prevFlyerPage" disabled>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15,18 9,12 15,6"/></svg>
                            Précédent
                        </button>
                        <span class="cd-pagination-info" id="flyerPaginationInfo">Page 1 sur 1</span>
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="nextFlyerPage" disabled>
                            Suivant
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9,18 15,12 9,6"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_forms) : ?>
        <!-- Forms Tab -->
        <div class="cd-tab-content <?php echo $first_tab === 'forms' ? 'active' : ''; ?>" id="tab-forms">
            <div class="cd-panel">
                <div class="cd-panel-header">
                    <div class="cd-panel-header-main">
                        <h2 class="cd-panel-title">
                            <span class="cd-title-icon">📋</span>
                            <span id="formTitle">Réponses aux Formulaires</span>
                        </h2>
                        <p class="cd-panel-subtitle">Consultez les réponses reçues via le formulaire</p>
                    </div>
                    <button type="button" class="cd-btn cd-btn-outline cd-btn-sm" id="refreshForms">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23,4 23,10 17,10"/><polyline points="1,20 1,14 7,14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                        Actualiser
                    </button>
                </div>
                
                <!-- Form Entries Table -->
                <div class="cd-form-entries-container">
                    <div class="cd-form-entries-table-wrap" id="formEntriesTable">
                        <div class="cd-loading">
                            <div class="cd-spinner"></div>
                            <span>Chargement des réponses...</span>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="cd-pagination" id="formsPagination" style="display: none;">
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="prevFormPage" disabled>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15,18 9,12 15,6"/></svg>
                            Précédent
                        </button>
                        <span class="cd-pagination-info" id="formPaginationInfo">Page 1 sur 1</span>
                        <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm" id="nextFormPage" disabled>
                            Suivant
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9,18 15,12 9,6"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_stats) : ?>
        <!-- Statistics Tab -->
        <div class="cd-tab-content <?php echo $first_tab === 'stats' ? 'active' : ''; ?>" id="tab-stats">
            <!-- Period Selector -->
            <div class="cd-stats-period-bar">
                <span class="cd-stats-period-label">Période :</span>
                <div class="cd-stats-period-buttons">
                    <button type="button" class="cd-period-btn" data-period="7">7 jours</button>
                    <button type="button" class="cd-period-btn active" data-period="30">30 jours</button>
                    <button type="button" class="cd-period-btn" data-period="90">90 jours</button>
                </div>
                <button type="button" class="cd-btn cd-btn-outline cd-btn-sm" id="refreshStats">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23,4 23,10 17,10"/><polyline points="1,20 1,14 7,14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                    Actualiser
                </button>
            </div>

            <!-- Stats Summary Cards -->
            <div class="cd-stats-cards">
                <div class="cd-stat-card cd-stat-visitors">
                    <div class="cd-stat-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div class="cd-stat-content">
                        <span class="cd-stat-label">Visiteurs aujourd'hui</span>
                        <span class="cd-stat-value" id="statVisitorsToday">-</span>
                        <span class="cd-stat-trend" id="statVisitorsTrend"></span>
                    </div>
                </div>
                <div class="cd-stat-card cd-stat-views">
                    <div class="cd-stat-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </div>
                    <div class="cd-stat-content">
                        <span class="cd-stat-label">Pages vues aujourd'hui</span>
                        <span class="cd-stat-value" id="statViewsToday">-</span>
                        <span class="cd-stat-trend" id="statViewsTrend"></span>
                    </div>
                </div>
                <div class="cd-stat-card cd-stat-week">
                    <div class="cd-stat-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <div class="cd-stat-content">
                        <span class="cd-stat-label">Visiteurs cette semaine</span>
                        <span class="cd-stat-value" id="statVisitorsWeek">-</span>
                    </div>
                </div>
                <div class="cd-stat-card cd-stat-month">
                    <div class="cd-stat-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    </div>
                    <div class="cd-stat-content">
                        <span class="cd-stat-label">Visiteurs ce mois</span>
                        <span class="cd-stat-value" id="statVisitorsMonth">-</span>
                    </div>
                </div>
                <div class="cd-stat-card cd-stat-online">
                    <div class="cd-stat-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
                    </div>
                    <div class="cd-stat-content">
                        <span class="cd-stat-label">En ligne maintenant</span>
                        <span class="cd-stat-value" id="statOnline">-</span>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="cd-stats-row">
                <div class="cd-panel cd-stats-chart-panel">
                    <div class="cd-panel-header">
                        <h3 class="cd-panel-title">📈 Évolution du trafic</h3>
                    </div>
                    <div class="cd-chart-container">
                        <canvas id="trafficChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Second Row: Top Articles + Traffic Sources -->
            <div class="cd-stats-row cd-stats-row-2col">
                <div class="cd-panel">
                    <div class="cd-panel-header">
                        <h3 class="cd-panel-title">🏆 Articles les plus vus</h3>
                    </div>
                    <div class="cd-top-articles" id="topArticlesList">
                        <div class="cd-loading">
                            <div class="cd-spinner"></div>
                        </div>
                    </div>
                </div>
                <div class="cd-panel">
                    <div class="cd-panel-header">
                        <h3 class="cd-panel-title">🔗 Sources de trafic</h3>
                    </div>
                    <div class="cd-traffic-sources">
                        <div class="cd-chart-container cd-chart-small">
                            <canvas id="sourcesChart"></canvas>
                        </div>
                        <div class="cd-sources-list" id="sourcesList">
                            <div class="cd-loading">
                                <div class="cd-spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Third Row: Browsers + Countries -->
            <div class="cd-stats-row cd-stats-row-2col">
                <div class="cd-panel">
                    <div class="cd-panel-header">
                        <h3 class="cd-panel-title">🌐 Navigateurs & Appareils</h3>
                    </div>
                    <div class="cd-browsers-section">
                        <div class="cd-browsers-charts">
                            <div class="cd-chart-container cd-chart-small">
                                <h4>Navigateurs</h4>
                                <canvas id="browsersChart"></canvas>
                            </div>
                            <div class="cd-chart-container cd-chart-small">
                                <h4>Appareils</h4>
                                <canvas id="platformsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="cd-panel">
                    <div class="cd-panel-header">
                        <h3 class="cd-panel-title">🌍 Pays des visiteurs</h3>
                    </div>
                    <div class="cd-countries-list" id="countriesList">
                        <div class="cd-loading">
                            <div class="cd-spinner"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Toast Notifications -->
    <div class="cd-toast-container" id="toastContainer"></div>
    
    <!-- Delete Confirmation Modal -->
    <div class="cd-modal" id="deleteModal">
        <div class="cd-modal-backdrop"></div>
        <div class="cd-modal-content">
            <div class="cd-modal-icon cd-modal-icon-danger">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
            <h3 class="cd-modal-title">Supprimer cet élément ?</h3>
            <p class="cd-modal-text">Cette action est irréversible.</p>
            <div class="cd-modal-actions">
                <button type="button" class="cd-btn cd-btn-ghost" id="cancelDelete">Annuler</button>
                <button type="button" class="cd-btn cd-btn-danger" id="confirmDelete">Supprimer</button>
            </div>
        </div>
    </div>
    
    <!-- Entry Detail Modal -->
    <div class="cd-modal cd-modal-entry" id="entryModal">
        <div class="cd-modal-backdrop"></div>
        <div class="cd-modal-content cd-modal-large">
            <div class="cd-modal-header">
                <h3 class="cd-modal-title">📋 Détail de la réponse</h3>
                <button type="button" class="cd-modal-close-btn" id="closeEntryModal" title="Fermer (Échap)">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="cd-modal-body" id="entryDetail">
                <div class="cd-loading">
                    <div class="cd-spinner"></div>
                </div>
            </div>
            <div class="cd-modal-footer">
                <button type="button" class="cd-btn cd-btn-primary" id="closeEntryModalBtn">Fermer</button>
            </div>
        </div>
    </div>
</div>
