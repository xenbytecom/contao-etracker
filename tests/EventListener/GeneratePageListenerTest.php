<?php

declare(strict_types=1);

/*
 * etracker integration for Contao CMS
 *
 * Copyright (c) 2026 Xenbyte, Stefan Brauner
 *
 * @author     Stefan Brauner <https://www.xenbyte.com>
 * @link       https://github.com/xenbytecom/contao-etracker
 * @license    MIT
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Xenbyte\ContaoEtracker\Tests\EventListener;

use Contao\BackendUser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Event\LayoutEvent;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\FrontendUser;
use Contao\PageModel;
use Contao\System;
use Contao\TestCase\ContaoTestCase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Xenbyte\ContaoEtracker\EventListener\GeneratePageListener;
use Xenbyte\ContaoEtracker\Model\EtrackerEventsModel;

class GeneratePageListenerTest extends ContaoTestCase
{
    private GeneratePageListener $listener;

    private MockObject $security;

    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $requestStack = $this->createMock(RequestStack::class);
        $this->listener = new GeneratePageListener($requestStack);

        $this->security = $this->createMock(Security::class);

        $this->container = $this->getContainerWithContaoConfiguration();

        $security = $this->createMock(Security::class);
        $this->container->set('security.helper', $security);
        $this->container->set('security.token_storage', $this->createMock(TokenStorageInterface::class));
        $this->container->set('security.firewall.map', $this->createMock(FirewallMap::class));
        $this->container->set('security.authentication.trust_resolver', $this->createMock(AuthenticationTrustResolver::class));
        $this->container->set('security.access.simple_role_voter', $this->createMock(RoleVoter::class));
        $this->container->set('database_connection', $this->createMock(Connection::class));
        $this->container->set('contao.routing.response_context_accessor', $this->createMock(ResponseContextAccessor::class));

        System::setContainer($this->container);
    }

    protected function tearDown(): void
    {
        $this->resetStaticProperties([BackendUser::class]);

        parent::tearDown();
    }

    public function testConstructorWithValidRequestStack(): void
    {
        $this->expectNotToPerformAssertions();

        $requestStack = $this->createMock(RequestStack::class);
        new GeneratePageListener($requestStack);
    }

    public function testDisabledTracking(): void
    {
        $config = $this->getDefaultConfig();
        $config['etrackerEnable'] = false;
        $rootPage = $this->mockClassWithProperties(PageModel::class, $config);

        $this->assertFalse($this->listener::isTrackingEnabled($rootPage));
    }

    public function testDisabledTrackingExcludedBEUser(): void
    {
        $user = $this->mockClassWithProperties(BackendUser::class, ['id' => 12]);

        $token = $this->createMock(TokenInterface::class);
        $token
            ->method('getUser')
            ->willReturn($user)
        ;

        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage
            ->method('getToken')
            ->willReturn($token)
        ;

        $this->container->set('security.token_storage', $tokenStorage);
        System::setContainer($this->container);

        $rootPage = $this->mockClassWithProperties(PageModel::class, $this->getDefaultConfig());

        $this->assertFalse($this->listener::isTrackingEnabled($rootPage));
    }

    public function testDisabledTrackingExcludedFEUser(): void
    {
        $user = $this->createMock(FrontendUser::class);
        $this->security
            ->method('getUser')
            ->willReturn($user)
        ;
        $this->container->set('security.helper', $this->security);
        System::setContainer($this->container);

        $rootPage = $this->mockClassWithProperties(PageModel::class, $this->getDefaultConfig());

        $this->assertFalse($this->listener::isTrackingEnabled($rootPage));
    }

    public function testEnabledTracking(): void
    {
        $rootPage = $this->mockClassWithProperties(PageModel::class, $this->getDefaultConfig());

        $this->assertTrue($this->listener::isTrackingEnabled($rootPage));
    }

    public function testScriptTagContainsAccountKeyAndDefaultSource(): void
    {
        $rootPage = $this->mockClassWithProperties(PageModel::class, $this->getDefaultConfig());

        $html = $this->listener->getScriptCode($rootPage);

        $this->assertStringContainsString('id="_etLoader"', $html);
        $this->assertStringContainsString('data-secure-code="abcdef"', $html);
        $this->assertStringContainsString('data-block-cookies="true"', $html);
        $this->assertStringContainsString('src="https://code.etracker.com/code/e.js"', $html);
    }

    public function testScriptTagUsesCustomTrackingDomainWithoutSsl(): void
    {
        $config = $this->getDefaultConfig();
        $config['etrackerTrackingDomain'] = 'stats.example.com';
        $config['rootUseSSL'] = false;
        $rootPage = $this->mockClassWithProperties(PageModel::class, $config);

        $html = $this->listener->getScriptCode($rootPage);

        $this->assertStringContainsString('src="//stats.example.com/code/e.js"', $html);
    }

    public function testInvalidTrackingDomainIsIgnored(): void
    {
        $config = $this->getDefaultConfig();
        $config['etrackerTrackingDomain'] = 'evil.example/x?';
        $rootPage = $this->mockClassWithProperties(PageModel::class, $config);

        $this->assertStringContainsString('src="https://code.etracker.com/code/e.js"', $this->listener->getScriptCode($rootPage));
    }

    public function testScriptTagRespectsDoNotTrackSetting(): void
    {
        $config = $this->getDefaultConfig();
        $rootPage = $this->mockClassWithProperties(PageModel::class, $config);

        $this->assertStringNotContainsString('data-respect-dnt', $this->listener->getScriptCode($rootPage));

        $config['etrackerDoNotTrack'] = true;
        $rootPage = $this->mockClassWithProperties(PageModel::class, $config);

        $this->assertStringContainsString('data-respect-dnt="true"', $this->listener->getScriptCode($rootPage));
    }

    /**
     * Der generatePage-Hook feuert bei modernen Twig-Layouts nicht, dort greift der
     * LayoutEvent. Beide Einstiegspunkte haengen an Attributen, die sonst unbemerkt
     * verlorengehen koennen.
     */
    public function testBothEntryPointsAreRegistered(): void
    {
        $reflection = new \ReflectionClass(GeneratePageListener::class);

        $hook = $reflection->getMethod('__invoke')->getAttributes(AsHook::class);
        $this->assertCount(1, $hook);
        $this->assertSame('generatePage', $hook[0]->getArguments()[0]);

        $listener = $reflection->getMethod('onLayoutEvent');
        $this->assertCount(1, $listener->getAttributes(AsEventListener::class));

        // Symfony leitet den Event-Namen aus dem Parametertyp ab. Reflection laedt die
        // Klasse nicht, der Test laeuft daher auch unter Contao 5.3 ohne LayoutEvent.
        $type = $listener->getParameters()[0]->getType();
        $this->assertInstanceOf(\ReflectionNamedType::class, $type);
        $this->assertSame(LayoutEvent::class, $type->getName());
    }

    /**
     * Ein eigener Text ist ein Datenwert und wird als String-Literal kodiert.
     */
    public function testCustomObjectTextIsEncodedAsStringLiteral(): void
    {
        $evt = $this->mockClassWithProperties(EtrackerEventsModel::class, [
            'event' => EtrackerEventsModel::EVT_CUSTOM,
            'selector' => 'a.special',
            'object' => EtrackerEventsModel::OBJ_CUSTOM_TEXT,
            'object_text' => '</script>O\'Brien',
            'category' => 'Kategorie',
            'action' => 'Klick',
        ]);

        $eventData = $this->listener->getEventVariables($evt);

        $this->assertStringStartsWith('"', $eventData['object']);
        $this->assertStringNotContainsString('<', $eventData['object']);
        $this->assertSame('</script>O\'Brien', json_decode($eventData['object'], false, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Objekte wie der Textinhalt werden beim Klick ausgewertet und duerfen nicht als
     * String an etracker gesendet werden.
     */
    public function testElementObjectIsJavaScriptExpression(): void
    {
        $evt = $this->mockClassWithProperties(EtrackerEventsModel::class, [
            'event' => EtrackerEventsModel::EVT_DOWNLOAD,
            'object' => EtrackerEventsModel::OBJ_HREF,
            'category' => 'Download',
            'action' => 'Download',
        ]);

        $eventData = $this->listener->getEventVariables($evt);

        $this->assertSame(EtrackerEventsModel::getObjectAttribute(EtrackerEventsModel::OBJ_HREF), $eventData['object']);
        $this->assertStringStartsWith('(evt.currentTarget.href', $eventData['object']);
        $this->assertStringNotContainsString('evt.target', $eventData['object']);
    }

    /**
     * @return array<string, mixed>
     */
    private function getDefaultConfig(): array
    {
        return [
            'id' => 99,
            'type' => 'root',
            'etrackerEnable' => true,
            'etrackerAccountKey' => 'abcdef',
            'etrackerOptimiser' => false,
            'etrackerDoNotTrack' => false,
            'rootUseSSL' => true,
            'etrackerTrackingDomain' => null,
            'etrackerExcludeFEUser' => true,
            'etrackerExcludeBEUser' => true,
            'etrackerDebug' => 'disabled',
            'etrackerCDIFEUser' => false,
            'etrackerAreaname' => '',
        ];
    }
}
