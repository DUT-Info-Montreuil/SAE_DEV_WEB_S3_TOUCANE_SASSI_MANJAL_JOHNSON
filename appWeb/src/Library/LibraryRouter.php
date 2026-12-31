<?php
require_once __DIR__ . '/Controller/LibraryController.php';

class LibraryRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'index';
        $controller = new LibraryController(
            new WorkRepository(),
            new ReviewRepository(),
            new LibraryView(),
            new WorkView(),
            new SeriesRatingRepository(),
            new SeasonView()
        );

        if ($route === 'index') {
            $controller->index();
        } elseif ($route === 'ranking') {
            $controller->ranking();
        } elseif ($route === 'add') {
            $controller->addToLibrary();
        } elseif ($route === 'work') {
            $controller->work();
        } elseif ($route === 'rateWork') {
            $controller->rateWork();
        } elseif ($route === 'commentWork') {
            $controller->commentWork();
        } elseif ($route === 'updateComment') {
            $controller->updateComment();
        } elseif ($route === 'reportComment') {
            $controller->reportComment();
        } elseif ($route === 'markWatched') {
            $controller->markWatched();
        } elseif ($route === 'season') {
            $controller->season();
        } elseif ($route === 'rateSeason') {
            $controller->rateSeason();
        } elseif ($route === 'rateEpisode') {
            $controller->rateEpisode();
        } elseif ($route === 'resumeSeries') {
            $controller->resumeSeries();
        } elseif ($route === 'saveProgress') {
            $controller->saveProgress();
        } elseif ($route === 'setEpisodeWatched') {
            $controller->setEpisodeWatched();
        } elseif ($route === 'deleteComment') {
            $controller->deleteComment();
        } elseif ($route === 'myLibrary') {
            $controller->myLibrary();
        } else {
            http_response_code(404);
            die('Route inconnue dans catalogue');
        }
    }
}

