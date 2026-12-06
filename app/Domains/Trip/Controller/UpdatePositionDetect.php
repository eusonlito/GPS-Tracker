<?php declare(strict_types=1);

namespace App\Domains\Trip\Controller;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use App\Domains\Trip\Controller\Service\UpdatePositionDetect as ControllerService;

class UpdatePositionDetect extends UpdateAbstract
{
    public function __invoke(int $id): Response|RedirectResponse
    {
        $this->load($id);

        if ($response = $this->actionPost('updatePositionDelete')) {
            return $response;
        }

        $this->meta('title', __('trip-update-position-detect.meta-title', ['title' => $this->row->name]));

        return $this->page('trip.update-position-detect', $this->data());
    }

    protected function data(): array
    {
        $service = new ControllerService($this->request, $this->auth, $this->row);

        return $service->data($this->detect($service->detectData()));
    }

    protected function detect(array $data): array
    {
        return $this->action(data: $data)->updatePositionDetect();
    }

    protected function updatePositionDelete(): RedirectResponse
    {
        $this->action()->updatePositionDelete();

        $this->sessionMessage('success', __('trip-update-position.delete-success'));

        return redirect()->route('trip.update.position.detect', $this->row->id);
    }
}
