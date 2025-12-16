<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\UploadedFile;

class Image extends ActiveRecord
{
    public $imageFile;

    public static function tableName()
    {
        return '{{%images}}';
    }

    public function rules()
    {
        return [
            [['title', 'user_id'], 'required'],
            ['title', 'string', 'max' => 255],
            ['category_id', 'integer'],
            ['user_id', 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['category_id', 'exist', 'skipOnError' => true, 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id']],
            
            [['imageFile'], 'file', 'skipOnEmpty' => false, 'on' => 'create',
                'extensions' => 'png, jpg, jpeg, gif',
                'maxSize' => 10 * 1024 * 1024,
                'tooBig' => 'Файл не должен превышать 10MB'
            ],
            [['imageFile'], 'file', 'skipOnEmpty' => true, 'on' => 'update',
                'extensions' => 'png, jpg, jpeg, gif',
                'maxSize' => 10 * 1024 * 1024
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Название',
            'filename' => 'Файл',
            'category_id' => 'Категория',
            'user_id' => 'Пользователь',
            'upload_date' => 'Дата загрузки',
            'imageFile' => 'Изображение',
        ];
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($this->isNewRecord) {
                $this->upload_date = time();
            }
            return true;
        }
        return false;
    }

    public function upload()
    {
        if ($this->validate()) {
            $uploadPath = Yii::getAlias('@webroot/uploads/' . $this->user_id);
            
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }
            
            $fileName = time() . '_' . $this->imageFile->baseName . '.' . $this->imageFile->extension;
            $filePath = $uploadPath . '/' . $fileName;
            
            if ($this->imageFile->saveAs($filePath)) {
                $this->filename = $fileName;
                return true;
            }
        }
        return false;
    }

    public function getImageUrl()
    {
        return Yii::getAlias('@web/uploads/' . $this->user_id . '/' . $this->filename);
    }

    public function getThumbUrl()
    {
        return $this->getImageUrl();
    }

    public function afterDelete()
    {
        parent::afterDelete();

        $filePath = Yii::getAlias('@webroot/uploads/' . $this->user_id . '/' . $this->filename);
        
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }
}