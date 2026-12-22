<?php

namespace App\Services;

/**
 * The property Financials-calculator model (owner, 17 Oct 2026: "keep it. Your call"), moved out
 * of PropertyController::financials() unchanged so the member dashboard can reuse it.
 * See CLAUDE.md "Property Listing Card + Detail Page" for the documented formula.
 *
 * $fraction = null -> investor figures for ONE chip (property detail page, as before);
 * $fraction = 0.25 -> investor figures for a 25% stake (member dashboard).
 * Illustrative/computed only -- not actual money.
 */
class PropertyFinancials
{
    public static function compute($p, ?float $fraction = null): array
    {
        $priceInr = (float) ($p->expected_price_lacs ?? 0) * 100000;
        $downPaymentPct = (float) ($p->down_payment_pct ?? 20);
        $interestRatePct = (float) ($p->loan_interest_rate_pct ?? 8.5);
        $closingCostsPct = (float) ($p->closing_costs_pct ?? 2);
        $appreciationPct = (float) ($p->annual_appreciation_pct ?? 5);

        $downPayment = round($priceInr * $downPaymentPct / 100);
        $loanPrincipal = max($priceInr - $downPayment, 0);
        $closingCosts = round($priceInr * $closingCostsPct / 100);

        // Standard amortization payment formula, 20-year fixed term.
        $monthlyRate = $interestRatePct / 100 / 12;
        $termMonths = 20 * 12;
        $monthlyLoanPayment = $loanPrincipal > 0 && $monthlyRate > 0
            ? round($loanPrincipal * $monthlyRate / (1 - (1 + $monthlyRate) ** -$termMonths))
            : 0;

        $monthlyRent = $p->currently_on_lease && $p->lease_rent_per_month
            ? (float) $p->lease_rent_per_month
            : round($priceInr * (float) ($p->gross_yield_pct ?? 0) / 100 / 12);

        $monthlyOverheads = (float) ($p->monthly_fixed_overheads ?? 0);
        $wholeMonthlyNetCashflow = round($monthlyRent - $monthlyOverheads - $monthlyLoanPayment);
        $wholeAnnualNetCashflow = $wholeMonthlyNetCashflow * 12;

        $immediateInvestment = (float) ($p->single_chip_value ?? 0) ?: $downPayment;
        $chipFraction = $priceInr > 0 ? $immediateInvestment / $priceInr : 0;
        // Dashboard: scale to the member's own stake instead of one chip.
        if ($fraction !== null) {
            $chipFraction = $fraction;
            $immediateInvestment = round($priceInr * $fraction);
        }
        $immediateInvestmentPct = $priceInr > 0 ? round($chipFraction * 100, 1) : null;

        $investorMonthlyCashflow = round($wholeMonthlyNetCashflow * $chipFraction);
        $investorAnnualCashflow = round($wholeAnnualNetCashflow * $chipFraction);

        $projection = [];
        foreach ([1, 3, 5, 10] as $year) {
            $appreciatedWhole = $priceInr * (1 + $appreciationPct / 100) ** $year;
            $projection[$year] = [
                'annual'  => $investorAnnualCashflow,
                'monthly' => $investorMonthlyCashflow,
                'appreciation_gain' => round(($appreciatedWhole - $priceInr) * $chipFraction),
            ];
        }

        return [
            'gross_yield_pct'        => $p->gross_yield_pct,
            'immediate_investment'   => $immediateInvestment,
            'immediate_investment_pct' => $immediateInvestmentPct,
            'single_chip_value'      => $p->single_chip_value,
            'property_price_inr'     => round($priceInr),
            'valuator_report_price_lacs' => $p->valuator_report_price_lacs,
            'valuator_report_url'    => $p->valuator_report_url,
            'historical_high_price_lacs' => $p->historical_high_price_lacs,
            'historical_high_date'   => $p->historical_high_date,
            'historical_low_price_lacs' => $p->historical_low_price_lacs,
            'historical_low_date'    => $p->historical_low_date,
            // Investor-prorated slider values (chip fraction of the whole-property figures)
            'purchase_price_investor'=> round($priceInr * $chipFraction),
            'down_payment_investor'  => round($downPayment * $chipFraction),
            'closing_costs_investor' => round($closingCosts * $chipFraction),
            'loan_interest_rate_pct' => $interestRatePct,
            'annual_appreciation_pct'=> $appreciationPct,
            'monthly_net_cashflow'   => $investorMonthlyCashflow,
            'annual_net_cashflow'    => $investorAnnualCashflow,
            'cum_net_cashflow_20yr'  => $investorAnnualCashflow * 20,
            'projection'             => $projection,
        ];
    }
}
