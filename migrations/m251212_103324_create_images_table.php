<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%images}}`.
 */
class m251212_103324_create_images_table extends Migration
{
/**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%images}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'category_id' => $this->integer(),
            'title' => $this->string(255)->notNull(),
            'filename' => $this->string(255)->notNull(),
            'upload_date' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey(
            'fk-images-user_id',
            '{{%images}}',
            'user_id',
            '{{%users}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-images-category_id',
            '{{%images}}',
            'category_id',
            '{{%categories}}',
            'id',
            'SET NULL'
        );

        $this->createIndex('idx-images-user_id', '{{%images}}', 'user_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-images-user_id', '{{%images}}');
        $this->dropForeignKey('fk-images-category_id', '{{%images}}');
        $this->dropTable('{{%images}}');
    }
}