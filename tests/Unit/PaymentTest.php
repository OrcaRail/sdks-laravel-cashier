<?php

declare(strict_types=1);

namespace OrcaRail\Cashier\Tests\Unit;

use OrcaRail\Cashier\Payment;
use OrcaRail\Cashier\Tests\TestCase;
use OrcaRail\OrcaRailObject;

final class PaymentTest extends TestCase
{
    public function test_checkout_url_prefers_next_action_redirect(): void
    {
        $payment = new Payment(new OrcaRailObject([
            'id' => 'pi_1',
            'status' => 'requires_confirmation',
            'pay_url' => 'https://pay.orcarail.com/pay/clean',
            'next_action' => [
                'type' => 'redirect_to_url',
                'redirect_to_url' => [
                    'url' => 'https://pay.orcarail.com/pay/with-secret',
                ],
            ],
        ]));

        // next_action redirect is preferred over the clean pay_url.
        $this->assertSame('https://pay.orcarail.com/pay/with-secret', $payment->checkoutUrl());
        $this->assertTrue($payment->requiresAction());
        $this->assertFalse($payment->isCompleted());
    }

    public function test_settlement_fields_of_a_non_custodial_payment(): void
    {
        $payment = new Payment(new OrcaRailObject([
            'id' => 'pi_nc',
            'status' => 'completed',
            'non_custodial' => true,
            'settlement' => [
                'type' => 'evm_receiver',
                'address' => '0x51f1aa6247ac75a7eee4eb23ceb11bff6f30e955',
                'tx_hash' => '0xclaim',
            ],
        ]));

        $this->assertTrue($payment->isNonCustodial());
        $this->assertSame('evm_receiver', $payment->settlementType());
        $this->assertSame('0x51f1aa6247ac75a7eee4eb23ceb11bff6f30e955', $payment->settlementAddress());
        $this->assertSame('0xclaim', $payment->settlementTransactionHash());
    }

    public function test_a_hub_charged_payment_reads_as_evm_hub(): void
    {
        $payment = new Payment(new OrcaRailObject([
            'id' => 'pi_hub',
            'status' => 'completed',
            'non_custodial' => true,
            'settlement' => [
                'type' => 'evm_hub',
                'address' => '0x0b52d774e3e0920634805f432fe585049ca87a02',
                'tx_hash' => '0xcharge',
            ],
        ]));

        $this->assertTrue($payment->isNonCustodial());
        $this->assertSame('evm_hub', $payment->settlementType());
        $this->assertSame('0xcharge', $payment->settlementTransactionHash());
    }

    public function test_a_response_without_settlement_fields_reads_as_legacy(): void
    {
        $payment = new Payment(new OrcaRailObject(['id' => 'pi_old', 'status' => 'processing']));

        $this->assertFalse($payment->isNonCustodial());
        $this->assertSame('legacy', $payment->settlementType());
        $this->assertNull($payment->settlementAddress());
        $this->assertNull($payment->settlementTransactionHash());
    }
}
