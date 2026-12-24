<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\AppAsset;
use app\widgets\Alert;
use yii\bootstrap5\Html;
use yii\bootstrap5\Modal;
use yii\helpers\Url;

AppAsset::register($this);

$this->registerCssFile('https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700&family=Nunito+Sans:wght@400;600;700&display=swap');
// Versão fixa e conferida: se o arquivo do CDN mudar, o navegador não o executa.
$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css', [
    'integrity' => 'sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+',
    'crossorigin' => 'anonymous',
]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/sweetalert2@11.26.29/dist/sweetalert2.min.css', [
    'integrity' => 'sha384-dCW5imOdApH6OwpFau8cZNKjqVbJYnCA5q+8YsMYP3XwXKsV6Jfz1u6MZLnXaBsS',
    'crossorigin' => 'anonymous',
]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/sweetalert2@11.26.29/dist/sweetalert2.all.min.js', [
    'depends' => [\yii\web\JqueryAsset::class],
    'integrity' => 'sha384-KYtC1+IvLr5uc4iwFAb6dkCx9rtaNx4G4O0VGR26A0J/J3h8zlFarq6fCxDXcdwo',
    'crossorigin' => 'anonymous',
]);

AppAsset::script($this, 'layouts/js/yii-confirm');
AppAsset::script($this, 'layouts/js/cartoes');

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, viewport-fit=cover']);
$this->registerMetaTag(['name' => 'theme-color', 'content' => '#4a2c20']);
$this->registerLinkTag(['rel' => 'icon', 'type' => 'image/png', 'href' => Yii::getAlias('@web/img/icone.png')]);

$logado = !Yii::$app->user->isGuest;
$controlador = Yii::$app->controller->id;

// Os quatro destinos do dia a dia; o restante fica em "Mais".
$principais = [
    ['Início', ['/site/index'], 'bi-house-heart', $controlador === 'site'],
    ['Receitas', ['/receita/index'], 'bi-journal-richtext', $controlador === 'receita'],
    ['Estoque', ['/ingrediente/index'], 'bi-basket3', $controlador === 'ingrediente'],
    ['Vendas', ['/venda/index'], 'bi-cash-coin', $controlador === 'venda'],
];
$secundarios = [
    ['Últimos lançamentos', ['/lancamento/index'], 'bi-clock-history', $controlador === 'lancamento'],
    ['Clientes', ['/cliente/index'], 'bi-people', $controlador === 'cliente'],
    ['Encomendas', ['/encomenda/index'], 'bi-calendar-check', $controlador === 'encomenda'],
    ['Outros gastos', ['/gasto/index'], 'bi-receipt', $controlador === 'gasto'],
];
$item = static fn(array $i, string $classe) => Html::a(
    '<i class="bi ' . $i[2] . '" aria-hidden="true"></i><span>' . Html::encode($i[0]) . '</span>',
    $i[1],
    ['class' => $classe . ($i[3] ? ' ativo' : ''), 'aria-current' => $i[3] ? 'page' : null]
);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <title><?= Html::encode($this->title) ?> | <?= Html::encode(Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="<?= $logado ? 'logado' : 'visitante' ?>">
<?php $this->beginBody() ?>

<?php if ($logado): ?>
<header class="topo">
    <div class="container topo-linha">
        <a class="marca" href="<?= Url::to(['/site/index']) ?>">
            <?= Html::img('@web/img/logo.png', ['alt' => '', 'width' => 54, 'height' => 42]) ?>
            <span><?= Html::encode(Yii::$app->name) ?></span>
        </a>
        <nav class="menu-topo" aria-label="Menu principal">
            <?php foreach (array_merge($principais, $secundarios) as $i): ?>
                <?= $item($i, 'menu-topo-item') ?>
            <?php endforeach; ?>
        </nav>
        <div class="dropdown menu-conta">
            <button type="button" class="btn-conta" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Minha conta">
                <i class="bi bi-person-circle" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text">Olá, <?= Html::encode(Yii::$app->user->identity->username) ?></span></li>
                <li><button type="button" class="dropdown-item js-gerar-convite" data-url="<?= Url::to(['/usuario/gerar-convite']) ?>">Chamar outra pessoa</button></li>
                <li><?= Html::a('Sair', ['/site/logout'], ['class' => 'dropdown-item', 'data-method' => 'post']) ?></li>
            </ul>
        </div>
    </div>
</header>
<?php endif; ?>

<main id="main" role="main">
    <div class="container">
        <?= Alert::widget() ?>
        <?php if ($desfazer = Yii::$app->session->getFlash('desfazer')): ?>
            <?= Html::a('Desfazer', $desfazer, ['class' => 'btn btn-outline-primary w-100 mb-3', 'data' => ['method' => 'post', 'confirm' => 'Desfazer este lançamento? O estoque volta a ser como era antes dele.']]) ?>
        <?php endif; ?>
        <?= $content ?>
    </div>
</main>

<?php if ($logado): ?>
    <nav class="menu-baixo" aria-label="Menu">
        <?php foreach ($principais as $i): ?>
            <?= $item($i, 'menu-baixo-item') ?>
        <?php endforeach; ?>
        <button type="button" class="menu-baixo-item" data-bs-toggle="offcanvas" data-bs-target="#menu-mais" aria-controls="menu-mais">
            <i class="bi bi-three-dots" aria-hidden="true"></i><span>Mais</span>
        </button>
    </nav>

    <div class="offcanvas offcanvas-bottom folha" tabindex="-1" id="menu-mais" aria-labelledby="menu-mais-titulo">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="menu-mais-titulo">Olá, <?= Html::encode(Yii::$app->user->identity->username) ?></h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body">
            <?php foreach ($secundarios as $i): ?>
                <?= $item($i, 'folha-item') ?>
            <?php endforeach; ?>
            <button type="button" class="folha-item js-gerar-convite" data-bs-dismiss="offcanvas" data-url="<?= Url::to(['/usuario/gerar-convite']) ?>">
                <i class="bi bi-person-plus" aria-hidden="true"></i><span>Chamar outra pessoa</span>
            </button>
            <?= Html::a('<i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Sair</span>', ['/site/logout'], ['class' => 'folha-item', 'data-method' => 'post']) ?>
        </div>
    </div>

    <?php Modal::begin([
        'id' => 'convite-usuario-modal',
        'title' => 'Link para cadastro de usuário',
    ]); ?>
    <p>Copie o link abaixo e envie para a pessoa que você deseja cadastrar no sistema.</p>
    <div class="input-group">
        <input type="text" class="form-control" id="convite-usuario-link" readonly>
        <button type="button" class="btn btn-outline-primary" id="copiar-convite-usuario">Copiar link</button>
    </div>
    <?php Modal::end(); ?>

    <?php AppAsset::script($this, 'layouts/js/convite'); ?>
<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
