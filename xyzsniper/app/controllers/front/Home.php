<?php

class Home extends Controller {
  public function index() {
    $this->v('site/page', ['judul' => 'XYZ Sniper | Audit dengan data contoh']);
  }
}
