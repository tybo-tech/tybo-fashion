import { NgModule } from '@angular/core';
import { DropdownDirective } from 'src/app/shared/ui/dropdown.directive';
import { CarouselDirective } from 'src/app/shared/ui/carousel.directive';
import { CommonModule } from '@angular/common';
import { HomeComponent } from './home/home.component';
import { HomeRoutingModule } from './home-routing.module';
import { SignInComponent } from './sign-in/sign-in.component';
import { FooterComponent } from './footer/footer.component';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { CollectionsComponent } from './collections/collections.component';
import { CartComponent } from './cart/cart.component';
import { QtyComponent } from './qty/qty.component';
import { CheckoutCustomerComponent } from './checkout-customer/checkout-customer.component';
import { OrderTotalComponent } from './order-total/order-total.component';
import { ChooseDeliveryMethodComponent } from './choose-delivery-method/choose-delivery-method.component';
import { PaymentsComponent } from './payments/payments.component';
import { ChoosePaymentMethodComponent } from './choose-payment-method/choose-payment-method.component';
import { ChoosePaymentAmountComponent } from './choose-payment-amount/choose-payment-amount.component';
import { ShowBankingDetailsComponent } from './show-banking-details/show-banking-details.component';
import { PayfastComponent } from './payfast/payfast.component';
import { FavouriteComponent } from './favourite/favourite.component';
import { MainQtyComponent } from './main-qty/main-qty.component';
import { InputErrorComponent } from './input-error/input-error.component';
import { ModalHeaderHomeComponent } from './modal-header-home/modal-header-home.component';
import { UploadInputComponent } from './upload-input/upload-input.component';
import { MyProfileComponent } from './my-profile/my-profile.component';
import { InputComponent } from './shared/input/input.component';
import { ProfileContactComponent } from './profile-contact/profile-contact.component';
import { ProfileAddressComponent } from './profile-address/profile-address.component';
import { ProfileOrdersComponent } from './profile-orders/profile-orders.component';
import { ProfilePasswordComponent } from './profile-password/profile-password.component';
import { HomeMeasurementsComponent } from './home-measurements/home-measurements.component';
import { ProfileMeasurementsComponent } from './profile-measurements/profile-measurements.component';
import { OrderListImagesComponent } from './order-list-images/order-list-images.component';
import { ProfileOrderComponent } from './profile-order/profile-order.component';
import { ProfileJobItemsComponent } from './profile-job-items/profile-job-items.component';
import { ProfileJobItemComponent } from './profile-job-item/profile-job-item.component';
import { PaymentCallBackComponent } from './shoping-successful/payfast-callback.component';
import { ShopingCancelledComponent } from './shoping-cancelled/shoping-cancelled.component';
import { ShopingCallbackComponent } from './shoping-callback/shoping-callback.component';
import { ShopsComponent } from './shops/shops.component';
import { ProductCardComponent } from './product-card/product-card.component';
import { TuiHomeComponent } from './t-ui/tui-home/tui-home.component';
import { TuiNavComponent } from './t-ui/tui-nav/tui-nav.component';
import { TuiNewInComponent } from './t-ui/tui-new-in/tui-new-in.component';
import { TuiOccasionsComponent } from './t-ui/tui-occasions/tui-occasions.component';
import { TuiFeaturedDesignerComponent } from './t-ui/tui-featured-designer/tui-featured-designer.component';
import { TuiMomentsComponent } from './t-ui/tui-moments/tui-moments.component';
import { TuiTrustStripComponent } from './t-ui/tui-trust-strip/tui-trust-strip.component';
import { TuiSellCtaComponent } from './t-ui/tui-sell-cta/tui-sell-cta.component';
import { TuiSellComponent } from './t-ui/tui-sell/tui-sell.component';
import { OccasionsComponent } from './occasions/occasions.component';
import { OccasionComponent } from './occasion/occasion.component';
import { TuiProductCardComponent } from './tui-product-card/tui-product-card.component';
import { IntroComponent } from './intro/intro.component';
import { SeeMoreComponent } from './see-more/see-more.component';
import { MyShopBettaComponent } from './my-shop-betta/my-shop-betta.component';
import { SlidesComponent } from './slides/slides.component';
import { ShopFeedbackComponent } from './shop-feedback/shop-feedback.component';
import { ProductBettaComponent } from './product-betta/product-betta.component';
import { SizeComponent } from './size/size.component';
import { CheckoutComponent } from './checkout/checkout.component';
import { OrderSummaryComponent } from './order-summary/order-summary.component';
import { OrderSuccessfulComponent } from './order-successful/order-successful.component';
import { CheckoutNavComponent } from './checkout-nav/checkout-nav.component';
import { CartPageComponent } from './cart-page/cart-page.component';
import { SignupComponent } from './signup/signup.component';
import { ProfileNavComponent } from './profile-nav/profile-nav.component';
import { CollectionComponent } from './collection/collection.component';
import { ProductsBettaComponent } from './products-betta/products-betta.component';
import { CleanUpImagesComponent } from './clean-up-images/clean-up-images.component';
import { SuperDashboardComponent } from './super-dashboard/super-dashboard.component';
import { SuperNavComponent } from './super-nav/super-nav.component';
import { SuperCompaniesComponent } from './super-companies/super-companies.component';
import { SuperCompanyComponent } from './super-company/super-company.component';
import { SuperUsersComponent } from './super-users/super-users.component';
import { SuperUserComponent } from './super-user/super-user.component';
import { ContactUsModalComponent } from './contact-us-modal/contact-us-modal.component';
import { BookConsultationComponent } from './book-consultation/book-consultation.component';
import { ToggleButtonComponent } from './toggle-button/toggle-button.component';
import { LoadingComponent } from '../loading/loading.component';
import { MobileBackComponent } from './mobile-back/mobile-back.component';
import { ProductColorComponent } from './product-color/product-color.component';
import { ForgotPasswordComponent } from './forgot-password/forgot-password.component';
import { ResetPasswordComponent } from './reset-password/reset-password.component';
import { CartIconComponent } from './cart-icon/cart-icon.component';
import { GalleryShowCaseComponent } from './gallery-show-case/gallery-show-case.component';
import { GalleryShowCaseListComponent } from './gallery-show-case-list/gallery-show-case-list.component';
import { GalleryDetailsComponent } from './gallery-details/gallery-details.component';
import { HeroHeaderComponent } from './shop-v2/hero-header/hero-header.component';
import { CategorySectionComponent } from './shop-v2/category-section/category-section.component';
import { CategoryCardComponent } from './shop-v2/category-card/category-card.component';
import { FeaturedProductsSectionComponent } from './shop-v2/featured-products-section/featured-products-section.component';
import { StoreFooterComponent } from './shop-v2/store-footer/store-footer.component';
import { ExploreCollectionsComponent } from './shop-v2/explore-collections/explore-collections.component';

@NgModule({
  declarations: [
    HomeComponent,
    FooterComponent,
    CollectionsComponent,
    CartComponent,
    QtyComponent,
    CheckoutCustomerComponent,
    OrderTotalComponent,
    ChooseDeliveryMethodComponent,
    PaymentsComponent,
    ChoosePaymentMethodComponent,
    ChoosePaymentAmountComponent,
    ShowBankingDetailsComponent,
    PayfastComponent,
    FavouriteComponent,
    MainQtyComponent,
    InputErrorComponent,
    ModalHeaderHomeComponent,
    UploadInputComponent,
    MyProfileComponent,
    InputComponent,
    ProfileContactComponent,
    ProfileAddressComponent,
    ProfileOrdersComponent,
    ProfilePasswordComponent,
    HomeMeasurementsComponent,
    ProfileMeasurementsComponent,
    OrderListImagesComponent,
    ProfileOrderComponent,
    ProfileJobItemsComponent,
    ProfileJobItemComponent,
    PaymentCallBackComponent,
    ShopingCancelledComponent,
    ShopingCallbackComponent,
    ShopsComponent,
    TuiHomeComponent,
    TuiNavComponent,
    TuiNewInComponent,
    TuiOccasionsComponent,
    TuiFeaturedDesignerComponent,
    TuiMomentsComponent,
    TuiTrustStripComponent,
    TuiSellCtaComponent,
    TuiSellComponent,
    OccasionsComponent,
    OccasionComponent,
    TuiProductCardComponent,
    IntroComponent,
    SeeMoreComponent,
    MyShopBettaComponent,
    SlidesComponent,
    ShopFeedbackComponent,
    ProductBettaComponent,
    SizeComponent,
    CheckoutComponent,
    OrderSummaryComponent,
    OrderSuccessfulComponent,
    CheckoutNavComponent,
    CartPageComponent,
    SignInComponent,
    SignupComponent,
    ProfileNavComponent,
    CollectionComponent,
    ProductsBettaComponent,
    CleanUpImagesComponent,
    SuperDashboardComponent,
    SuperNavComponent,
    SuperCompaniesComponent,
    SuperCompanyComponent,
    SuperUsersComponent,
    SuperUserComponent,
    ContactUsModalComponent,
    BookConsultationComponent,
    ToggleButtonComponent,
    LoadingComponent,
    MobileBackComponent,
    ProductColorComponent,
    ForgotPasswordComponent,
    ResetPasswordComponent,
    CartIconComponent,
    GalleryShowCaseComponent,
    GalleryShowCaseListComponent,
    GalleryDetailsComponent,
    FeaturedProductsSectionComponent,
    StoreFooterComponent,
    ExploreCollectionsComponent,
  ],
  imports: [
    CommonModule,
    DropdownDirective,
    CarouselDirective,
    HomeRoutingModule,
    ReactiveFormsModule,
    FormsModule,
    CategoryCardComponent,
    CategorySectionComponent,
    ProductCardComponent,
    HeroHeaderComponent,

],
})
export class HomeModule {}
