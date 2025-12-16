<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use app\models\LoginForm;
use app\models\User;

class SiteController extends Controller
{
    public function behaviors()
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
        ];
    }

    public function actionIndex()
{
    if (Yii::$app->user->isGuest) {
        return $this->render('index');
    } else {
        return $this->redirect(['gallery/index']);
    }
}

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    public function actionRegister()
{
    if (!Yii::$app->user->isGuest) {
        return $this->goHome();
    }

    $model = new User();

    if ($model->load(Yii::$app->request->post())) {
        if ($model->validate()) {
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Регистрация прошла успешно. Теперь вы можете войти.');
                return $this->redirect(['login']);
            } else {
                Yii::$app->session->setFlash('error', 'Ошибка при сохранении пользователя.');
            }
        }
    }

    return $this->render('register', [
        'model' => $model,
    ]);
}

    public function actionError()
    {
        $exception = Yii::$app->errorHandler->exception;
        if ($exception !== null) {
            return $this->render('error', ['exception' => $exception]);
        }
    }
    public function actionCreateTestUser()
{
    User::deleteAll(['email' => 'admin@admin.admin']);
    
    $user = new User();
    $user->username = 'admin';
    $user->email = 'admin@admin.admin';
    $user->password = 'adminadmin';
    
    if ($user->save()) {
        echo "Пользователь создан!<br>";
        echo "Email: admin@admin.admin<br>";
        echo "Пароль: adminadmin<br>";
        echo "<a href='" . \yii\helpers\Url::to(['site/login']) . "'>Войти</a>";
    } else {
        echo "Ошибка: " . print_r($user->errors, true);
    }
    
    exit;
}
    
}