<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use app\models\Image;
use app\models\Category;

class GalleryController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $userId = Yii::$app->user->id;
        $categoryId = Yii::$app->request->get('category_id');
        
        $query = Image::find()->where(['user_id' => $userId]);
        
        if ($categoryId) {
            $query->andWhere(['category_id' => $categoryId]);
        }
        
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 12,
            ],
            'sort' => [
                'defaultOrder' => ['upload_date' => SORT_DESC],
            ],
        ]);
        
        $categories = Category::find()->where(['user_id' => $userId])->all();
        
        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'categories' => $categories,
            'selectedCategory' => $categoryId,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        
        return $this->render('view', [
            'model' => $model,
        ]);
    }

    public function actionCreate()
    {
        $model = new Image();
        $model->scenario = 'create';
        $model->user_id = Yii::$app->user->id;
        
        if ($model->load(Yii::$app->request->post())) {
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');
            
            if ($model->upload() && $model->save(false)) {
                Yii::$app->session->setFlash('success', 'Изображение успешно загружено.');
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                Yii::$app->session->setFlash('error', 'Ошибка при загрузке изображения.');
            }
        }
        
        $categories = Category::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->select(['name', 'id'])
            ->indexBy('id')
            ->column();
        
        return $this->render('create', [
            'model' => $model,
            'categories' => $categories,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $model->scenario = 'update';
        
        if ($model->load(Yii::$app->request->post())) {
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');
            
            if ($model->imageFile) {
                $oldFile = Yii::getAlias('@webroot/uploads/' . $model->user_id . '/' . $model->filename);
                $oldThumb = Yii::getAlias('@webroot/uploads/' . $model->user_id . '/thumbs/' . $model->filename);
                
                if (file_exists($oldFile)) unlink($oldFile);
                if (file_exists($oldThumb)) unlink($oldThumb);
                
                if ($model->upload()) {
                    $model->save(false);
                    Yii::$app->session->setFlash('success', 'Изображение успешно обновлено.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } else {
                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Изображение успешно обновлено.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }
        
        $categories = Category::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->select(['name', 'id'])
            ->indexBy('id')
            ->column();
        
        return $this->render('update', [
            'model' => $model,
            'categories' => $categories,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        
        if ($model->delete()) {
            Yii::$app->session->setFlash('success', 'Изображение удалено.');
        } else {
            Yii::$app->session->setFlash('error', 'Ошибка при удалении изображения.');
        }
        
        return $this->redirect(['index']);
    }

    public function actionCategories()
    {
        $model = new Category();
        $model->user_id = Yii::$app->user->id;
        
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Категория создана.');
            return $this->refresh();
        }
        
        $categories = Category::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
        
        return $this->render('categories', [
            'model' => $model,
            'categories' => $categories,
        ]);
    }

    public function actionDeleteCategory($id)
    {
        $model = Category::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('Категория не найдена.');
        }
        
        $imagesCount = Image::find()->where(['category_id' => $id])->count();
        
        if ($imagesCount > 0) {
            Yii::$app->session->setFlash('error', 'Нельзя удалить категорию, в которой есть изображения.');
        } else {
            $model->delete();
            Yii::$app->session->setFlash('success', 'Категория удалена.');
        }
        
        return $this->redirect(['categories']);
    }

    protected function findModel($id)
    {
        $model = Image::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        
        if ($model === null) {
            throw new \yii\web\NotFoundHttpException('Изображение не найдено.');
        }
        
        return $model;
    }
}