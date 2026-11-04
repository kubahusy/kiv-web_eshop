<?php
class HomeController {
    
    private function render(string $viewName, array $data = []) {
        extract($data);

        include ROOT_DIR . '/views/layouts/header.php';
        include ROOT_DIR . '/views/' . $viewName . '.php';
        include ROOT_DIR . '/views/layouts/footer.php';
    }

    public function index() {
        $data = [
            'nadpis' => 'Vítejte v našem e-shopu s obuví!',
            'popis' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.'
        ];

        $this->render('home', $data);
    }
}