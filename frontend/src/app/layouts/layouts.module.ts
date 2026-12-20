import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';

// Componente principal
import { MainLayout } from './main-layout/main-layout.component';

// Subcomponentes del MainLayout
import { Sidebar } from './main-layout/components/sidebar/sidebar.component';
import { MainNavigation } from './main-layout/components/main-navigation/main-navigation.component';
import { Brand } from './main-layout/components/brand/brand.component';
import { UserActions } from './main-layout/components/user-actions/user-actions.component';
import { MobileHeader } from './main-layout/components/mobile-header/mobile-header.component';
import { MobileFooter } from './main-layout/components/mobile-footer/mobile-footer.component';

@NgModule({
  declarations: [
    MainLayout,
    Sidebar,
    MainNavigation,
    Brand,
    UserActions,
    MobileHeader,
    MobileFooter
  ],
  imports: [
    CommonModule,
    RouterModule
  ],
  exports: [
    MainLayout
  ]
})
export class LayoutsModule { }