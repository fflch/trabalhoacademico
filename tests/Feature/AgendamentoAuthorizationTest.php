<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\File;
use App\Models\User;
use App\Http\Controllers\AgendamentoController;
use Fflch\LaravelFflchStepper\Stepper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AgendamentoAuthorizationTest extends TestCase
{
    public function test_agendamento_show_route_requires_authentication(): void
    {
        $route = Route::getRoutes()->getByName('agendamentos.show');

        $this->assertNotNull($route);
        $this->assertContains('auth', $route->gatherMiddleware());
    }

    public function test_agendamento_index_rejects_missing_user_before_checking_admin_gate(): void
    {
        try {
            (new AgendamentoController)->index(request());
            $this->fail('The index action should reject requests without an authenticated user.');
        } catch (HttpException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
        }
    }

    public function test_owner_can_open_an_unpublished_agendamento(): void
    {
        $user = new User;
        $user->id = 10;
        Auth::login($user);

        $agendamento = new Agendamento([
            'user_id' => $user->id,
            'publicado' => 'Não',
            'status' => 'Em Elaboração',
            'data_da_defesa' => '01/01/2030 00:00',
        ]);
        $stepper = \Mockery::mock(Stepper::class);
        $stepper->shouldReceive('setCurrentStepName')->once()->with('Em Elaboração');
        $stepper->shouldReceive('render')->once()->andReturn('');

        $view = (new AgendamentoController)->show($agendamento, $stepper);

        $this->assertSame('agendamentos.show', $view->name());
    }

    public function test_guest_cannot_download_files_even_for_publicly_visible_agendamentos(): void
    {
        foreach (['Não', 'Sim'] as $publicado) {
            $agendamento = new Agendamento([
                'publicado' => $publicado,
                'status' => 'Em Avaliação',
            ]);
            $file = new File;
            $file->setRelation('agendamento', $agendamento);

            $this->assertFalse(Gate::forUser(null)->allows('view', $file));
        }
    }
}
