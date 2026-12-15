<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Consejo;
use app\models\ContactForm;
use app\models\LoginForm;
use app\models\Registro;
use yii\captcha\CaptchaAction;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly MailerInterface $mailer,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
                'defaultName' => 'Error',
                'defaultMessage' => 'Se ha producido un error interno en el servidor.',
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
                'transparent' => true,
            ],
        ];
    }

    /**
     * Muestra la portada pública y los accesos rápidos para usuarios autenticados.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $consejosDestacados = [];

        try {
            $consejosDestacados = Consejo::find()
                ->where(['visible' => 1])
                ->orderBy(['fecha_publicacion' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(3)
                ->all();
        } catch (\Throwable $e) {
            Yii::warning('No se pudieron cargar los consejos destacados en portada: ' . $e->getMessage(), __METHOD__);
        }

        return $this->render('index', [
            'consejosDestacados' => $consejosDestacados,
        ]);
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect($this->destinoTrasLogin());
        }

        $model = new LoginForm($this->security);

        if ($model->load($this->request->post()) && $model->login()) {
            return $this->goBack($this->destinoTrasLogin());
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Destino por defecto tras iniciar sesión.
     * Redirige al panel de flujo de caja (/panel/index, C3) en cuanto esté disponible
     * en el proyecto, manteniendo la portada como respaldo seguro mientras tanto.
     *
     * @return array<int, string>|string
     */
    private function destinoTrasLogin(): array|string
    {
        return class_exists(PanelController::class) ? ['/panel/index'] : Yii::$app->homeUrl;
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        $usuarioId = Yii::$app->user->id;

        if (Yii::$app->user->logout()) {
            try {
                if (!Registro::registrar(
                    Registro::CLASE_INFO,
                    'login',
                    'Cierre de sesión correcto.',
                    $usuarioId
                )) {
                    Yii::error('No se pudo registrar el cierre de sesión.', __METHOD__);
                }
            } catch (\Throwable $e) {
                Yii::error('Error al registrar el cierre de sesión.', __METHOD__);
            }
        }

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact(): Response|string
    {
        $model = new ContactForm();

        $contact = $model->load($this->request->post()) && $model->contact(
            $this->mailer,
            Yii::$app->params['adminEmail'],
            Yii::$app->params['senderEmail'],
            Yii::$app->params['senderName'],
        );

        if ($contact) {
            Yii::$app->session->setFlash(
                'success',
                'Gracias por contactar con nosotros. Te responderemos lo antes posible.',
            );

            return $this->refresh();
        }

        return $this->render('contact', ['model' => $model]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }
}
