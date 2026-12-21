<?php

/*
 * Bear CMS addon for Bear Framework
 * https://bearcms.com/
 * Copyright (c) Amplilabs Ltd.
 * Free to use under the MIT license.
 */

namespace BearCMS\Internal;

use BearCMS\Internal\Data\Elements;
use BearCMS\Internal\Data\Settings;
use BearCMS\Internal\Data\UploadsSize;
use BearFramework\App;

/**
 * @internal
 * @codeCoverageIgnore
 */
class Maintenance
{

    /**
     * DEPRECATED. Will be removed in future versions.
     * Used by addons.
     */
    static $fixUploadsSizeCallbacks = [];

    /**
     * 
     * @param boolean $preview
     * @return array
     */
    static function fixUploadsSize($preview): array
    {

        $app = App::get();
        //$bearCMS = $app->bearCMS;

        //$files = [];

        // $elementsContainersToCheck = [];

        // // Pages

        // $pages = $bearCMS->data->pages->getList();
        // foreach ($pages as $page) {
        //     $elementsContainersToCheck[] = 'bearcms-page-' . $page->id;
        //     $pageImage = (string)$page->image;
        //     if (strlen($pageImage) > 0) {
        //         $files[] = str_replace('appdata://', '', $pageImage);
        //     }
        // }
        // if (array_search('bearcms-page-home', $elementsContainersToCheck) === false) {
        //     $elementsContainersToCheck[] = 'bearcms-page-home';
        // }

        // // Blog posts

        // $blogPosts = $bearCMS->data->blogPosts->getList();
        // foreach ($blogPosts as $blogPost) {
        //     $elementsContainersToCheck[] = 'bearcms-blogpost-' . $blogPost->id;
        //     $blogPostImage = (string)$blogPost->image;
        //     if (strlen($blogPostImage) > 0) {
        //         $files[] = str_replace('appdata://', '', $blogPostImage);
        //     }
        // }
        // if (array_search('bearcms-page-home', $elementsContainersToCheck) === false) {
        //     $elementsContainersToCheck[] = 'bearcms-page-home';
        // }

        // // Custom files

        // $customFiles = $app->data->getList()->filterBy('key', 'bearcms/files/custom/', 'startWith');
        // foreach ($customFiles as $customFile) {
        //     $files[] = $customFile->key;
        // }

        // // Elements

        // foreach ($elementsContainersToCheck as $elementsContainerID) {
        //     $files = array_merge($files, ElementsDataHelper::getContainerUploadsSizeItems($elementsContainerID));
        // }

        // Items from addons

        // foreach (self::$fixUploadsSizeCallbacks as $callback) {
        //     $files = array_merge($files, call_user_func($callback));
        // }

        $currentItems = UploadsSize::getData();

        $itemsToKeep = [];
        $itemsToDelete = [];
        $itemsToUpdate = [];

        foreach ($currentItems as $key => $size) {
            if ($app->data->exists($key)) {
                $realSize = filesize('appdata://' . $key);
                if ($size !== $realSize) {
                    $itemsToUpdate[$key] = $realSize;
                } else {
                    $itemsToKeep[$key] = $size;
                }
            } else {
                $itemsToDelete[] = $key;
            }
        }

        $result = [
            'mode' => ($preview ? 'preview' : 'fix'),
            'keep' => $itemsToKeep,
            'delete' => $itemsToDelete,
            'update' => $itemsToUpdate
        ];

        if (!$preview) {
            foreach ($itemsToUpdate as $key => $size) {
                UploadsSize::add($key, $size);
            }
            foreach ($itemsToDelete as $key) {
                UploadsSize::remove($key);
            }
        }

        return $result;
    }

    /**
     * 
     * @param boolean $preview
     * @return array
     */
    static function optimizeSettings(bool $preview): array
    {
        $result = [];
        $result['icons'] = Settings::updateIconsDetails($preview);
        return $result;
    }

    /**
     * 
     * @param boolean $preview
     * @return array
     */
    static function optimizeElements(bool $preview): array
    {
        $result = [];
        $app = App::get();
        $list = $app->data->getList()
            ->filterBy('key', 'bearcms/elements/element/', 'startWith')
            ->sliceProperties(['key']);
        foreach ($list as $item) {
            $dataKey = $item->key;
            $elementData = Elements::decodeElementRawData($app->data->getValue($dataKey));
            $optimizedElementData = Elements::getOptimizedElementData($elementData);
            if (is_array($optimizedElementData)) {
                $result[$dataKey] = [
                    'old' => $elementData,
                    'new' => $optimizedElementData
                ];
                if (!$preview) {
                    $app->data->duplicate($dataKey, '.recyclebin/bearcms/update-' . str_replace('.', '-', microtime(true)) . '-' . str_replace('/', '-', $dataKey));
                    $app->data->setValue($dataKey, Elements::encodeElementData($optimizedElementData));
                }
            }
        }
        return $result;
    }

    /**
     * 
     * @param boolean $preview
     * @return array
     */
    static function optimizeData(bool $preview): array
    {
        $result = [];
        $result['settings'] = self::optimizeSettings($preview);
        $result['elements'] = self::optimizeElements($preview);
        return $result;
    }

    /**
     * 
     * @param boolean $preview
     * @return array
     */
    static function fixStructuralElements(bool $preview): array
    {
        $result = [];
        $app = App::get();
        $list = $app->data->getList()
            ->filterBy('key', 'bearcms/elements/container/', 'startWith')
            ->sliceProperties(['key']);
        foreach ($list as $item) {
            $dataKey = $item->key;
            $fixResult = Elements::fixContainerStructuralElements($dataKey, $preview);
            if (!empty($fixResult)) {
                $result[$dataKey] = $fixResult;
            }
        }
        return $result;
    }
}
